<?php declare(strict_types=1);
/*
 * This file is part of phpcov.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace SebastianBergmann\PHPCOV;

use const PHP_EOL;
use function array_key_exists;
use function array_key_last;
use function array_map;
use function count;
use function fclose;
use function fgets;
use function fopen;
use function implode;
use function ksort;
use function preg_match;
use function sprintf;
use function str_starts_with;
use function trim;
use SebastianBergmann\CodeCoverage\Serialization\Serializer;

/**
 * Explains why files with serialized code coverage data cannot be read, and what
 * can be done about it, after phpunit/php-code-coverage refused to read them.
 */
final class SerializationFormatMismatch
{
    /**
     * Files written by phpunit/php-code-coverage 14.1.2 and older do not contain
     * serialization format information.
     */
    private const int NO_FORMAT_INFORMATION = -1;

    /**
     * For each serialization format: the first version of phpunit/php-code-coverage
     * that writes it, and the first and the last version of phpcov that read it. The
     * last version of phpcov is null for the format that is still being read.
     *
     * A row must be added when phpunit/php-code-coverage changes the serialization format.
     *
     * @var non-empty-array<positive-int, array{phpCodeCoverage: non-empty-string, phpcov: array{non-empty-string, ?non-empty-string}}>
     */
    private const array FORMATS = [
        1 => ['phpCodeCoverage' => '14.1.3', 'phpcov' => ['13.0.1', '13.0.1']],
        3 => ['phpCodeCoverage' => '14.3.0', 'phpcov' => ['13.1.0', '13.1.0']],
        4 => ['phpCodeCoverage' => '14.3.5', 'phpcov' => ['13.1.1', '13.2.1']],
        5 => ['phpCodeCoverage' => '14.6.0', 'phpcov' => ['13.3.0', '13.3.1']],
        6 => ['phpCodeCoverage' => '14.7.0', 'phpcov' => ['13.3.2', null]],
    ];

    /**
     * @param list<string> $files
     */
    public function explain(array $files): ?string
    {
        $filesByFormat = [];
        $unreadable    = 0;

        foreach ($files as $file) {
            $format = $this->format($file);

            if ($format === null || $format === Serializer::SERIALIZATION_FORMAT) {
                continue;
            }

            $filesByFormat[$format][] = $file;
            $unreadable++;
        }

        if ($filesByFormat === []) {
            return null;
        }

        ksort($filesByFormat);

        $supported = sprintf(
            'phpcov %s, which reads serialization format %d',
            Application::version(),
            Serializer::SERIALIZATION_FORMAT,
        );

        $versions = $this->versionsOfPhpCodeCoverage(Serializer::SERIALIZATION_FORMAT);

        if ($versions !== null) {
            $supported .= sprintf(' (phpunit/php-code-coverage %s)', $versions);
        }

        if (count($files) === 1) {
            $paragraphs = [sprintf('The file cannot be read by %s.', $supported)];
        } else {
            $paragraphs = [sprintf('%d of %d files cannot be read by %s.', $unreadable, count($files), $supported)];
        }

        foreach ($filesByFormat as $format => $filesWithFormat) {
            $lines = [
                $this->description($format) . ':',
                ...array_map(static fn (string $file): string => '  ' . $file, $filesWithFormat),
            ];

            $remedy = $this->remedy($format, count($filesWithFormat) === 1 ? 'this file' : 'these files');

            if ($remedy !== null) {
                $lines[] = $remedy;
            }

            $paragraphs[] = implode(PHP_EOL, $lines);
        }

        return implode(PHP_EOL . PHP_EOL, $paragraphs);
    }

    /**
     * Returns null when the file is neither a file with serialization format information
     * nor a file that was written before that information was introduced.
     */
    private function format(string $path): ?int
    {
        $file = @fopen($path, 'r');

        if ($file === false) {
            return null;
        }

        $firstLine  = fgets($file);
        $secondLine = fgets($file);

        fclose($file);

        if ($firstLine === false) {
            return null;
        }

        if (preg_match('/^<\?php \/\/ phpunit\/php-code-coverage serialization format (\d+)$/', trim($firstLine), $matches) === 1) {
            return (int) $matches[1];
        }

        if (trim($firstLine) === '<?php' &&
            $secondLine !== false &&
            str_starts_with($secondLine, "return \\unserialize(<<<'END_OF_COVERAGE_SERIALIZATION'")) {
            return self::NO_FORMAT_INFORMATION;
        }

        return null;
    }

    private function description(int $format): string
    {
        if ($format === self::NO_FORMAT_INFORMATION) {
            return 'No serialization format information, written by phpunit/php-code-coverage 14.1.2 or older';
        }

        $versions = $this->versionsOfPhpCodeCoverage($format);

        if ($versions !== null) {
            return sprintf(
                'Serialization format %d, written by phpunit/php-code-coverage %s',
                $format,
                $versions,
            );
        }

        if ($format > array_key_last(self::FORMATS)) {
            return sprintf(
                'Serialization format %d, which is newer than the formats this version of phpcov knows',
                $format,
            );
        }

        return sprintf(
            'Serialization format %d, which no release of phpunit/php-code-coverage writes',
            $format,
        );
    }

    /**
     * @param 'these files'|'this file' $files
     */
    private function remedy(int $format, string $files): ?string
    {
        if ($format === self::NO_FORMAT_INFORMATION) {
            return sprintf(
                'Use the version of phpcov that was released for the version of phpunit/php-code-coverage that wrote %s: ' .
                'phpcov 13.0.0 for 14.0.0 to 14.1.2, phpcov 12 for 13, phpcov 11 for 12, phpcov 10 for 11, phpcov 9 for 10, phpcov 8 for 9.',
                $files,
            );
        }

        if (!array_key_exists($format, self::FORMATS)) {
            if ($format > array_key_last(self::FORMATS)) {
                return sprintf('Use a newer version of phpcov for %s.', $files);
            }

            return null;
        }

        [$first, $last] = self::FORMATS[$format]['phpcov'];

        if ($last === null) {
            // Only possible when phpcov is used with a version of phpunit/php-code-coverage
            // that is newer than the versions this version of phpcov knows
            return sprintf(
                'Use phpcov %s or newer with a version of phpunit/php-code-coverage that writes serialization format %d for %s, ' .
                'or collect code coverage with a version of phpunit/php-code-coverage that writes serialization format %d.',
                $first,
                $format,
                $files,
                Serializer::SERIALIZATION_FORMAT,
            );
        }

        return sprintf(
            'Use phpcov %s for %s, or collect code coverage with a version of phpunit/php-code-coverage that writes serialization format %d.',
            $first === $last ? $first : $first . ' to ' . $last,
            $files,
            Serializer::SERIALIZATION_FORMAT,
        );
    }

    /**
     * Returns null for a serialization format this version of phpcov does not know.
     *
     * @return ?non-empty-string
     */
    private function versionsOfPhpCodeCoverage(int $format): ?string
    {
        if (!array_key_exists($format, self::FORMATS)) {
            return null;
        }

        $first = self::FORMATS[$format]['phpCodeCoverage'];

        foreach (self::FORMATS as $otherFormat => $versions) {
            if ($otherFormat > $format) {
                return sprintf('%s or newer, but older than %s', $first, $versions['phpCodeCoverage']);
            }
        }

        return $first . ' and newer';
    }
}
