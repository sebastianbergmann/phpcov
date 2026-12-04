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
use function array_slice;
use function count;
use function is_dir;
use function printf;
use function realpath;
use SebastianBergmann\CodeCoverage\Exception as CodeCoverageException;
use SebastianBergmann\CodeCoverage\Report\Facade as ReportFacade;
use SebastianBergmann\CodeCoverage\Report\Thresholds;
use SebastianBergmann\CodeCoverage\Serialization\FileCouldNotBeReadException;
use SebastianBergmann\CodeCoverage\Serialization\Merger as CoverageMerger;
use SebastianBergmann\CodeCoverage\Serialization\Serializer;
use SebastianBergmann\CodeCoverage\Serialization\VersionMismatchException;
use SebastianBergmann\FileIterator\Facade;

final class MergeCommand implements Command
{
    private const int MAXIMUM_NUMBER_OF_FILES_LISTED_IN_WARNING = 10;

    public function run(Arguments $arguments): int
    {
        if (!is_dir($arguments->directory())) {
            printf(
                '"%s" is not a directory' . PHP_EOL,
                $arguments->directory(),
            );

            return 255;
        }

        if (!$arguments->reportConfigured()) {
            print 'No code coverage report configured' . PHP_EOL;

            return 255;
        }

        $files = (new Facade)->getFilesAsArray(
            $arguments->directory(),
            ['.cov'],
        );

        if ($files === []) {
            printf(
                'No "%s/*.cov" files found' . PHP_EOL,
                realpath($arguments->directory()),
            );

            return 255;
        }

        try {
            $merged = (new CoverageMerger)->merge(
                $files,
                $arguments->requireMatchingGitInformation(),
                $arguments->requireMatchingPhpVersion(),
                $arguments->requireMatchingCodeCoverageDriver(),
                $arguments->requireMatchingBasePaths(),
                $arguments->requireMatchingGranularity(),
            );
        } catch (FileCouldNotBeReadException|VersionMismatchException $e) {
            print ((new SerializationFormatMismatch)->explain($files) ?? $e->getMessage()) . PHP_EOL;

            return 255;
            // @codeCoverageIgnoreStart
        } catch (CodeCoverageException $e) {
            print $e->getMessage() . PHP_EOL;

            return 255;
            // @codeCoverageIgnoreEnd
        }

        if ($arguments->source() !== null) {
            $merged['basePath'] = $arguments->source();
        }

        if ($arguments->php() !== null) {
            print 'Generating code coverage report in PHP format ... ';

            (new Serializer)->write($arguments->php(), $merged);

            print 'done' . PHP_EOL;
        }

        $reportFacade = ReportFacade::fromSerializedData($merged);

        $this->warnAboutFilesThatWereNotFound(
            $reportFacade->filesThatWereNotFound(),
            $merged['basePath'],
            $arguments->source() !== null,
        );

        if ($arguments->clover() !== null) {
            print 'Generating code coverage report in Clover XML format ... ';

            $reportFacade->renderClover($arguments->clover());

            print 'done' . PHP_EOL;
        }

        if ($arguments->openClover() !== null) {
            print 'Generating code coverage report in OpenClover XML format ... ';

            $reportFacade->renderOpenClover($arguments->openClover());

            print 'done' . PHP_EOL;
        }

        if ($arguments->cobertura() !== null) {
            print 'Generating code coverage report in Cobertura XML format ... ';

            $reportFacade->renderCobertura($arguments->cobertura());

            print 'done' . PHP_EOL;
        }

        if ($arguments->crap4j() !== null) {
            print 'Generating code coverage report in Crap4J XML format ... ';

            $reportFacade->renderCrap4j($arguments->crap4j());

            print 'done' . PHP_EOL;
        }

        if ($arguments->html() !== null) {
            print 'Generating code coverage report in HTML format ... ';

            $reportFacade->renderHtml($arguments->html(), '', null, null, null, $arguments->htmlViews());

            print 'done' . PHP_EOL;
        }

        if ($arguments->jsonl() !== null) {
            print 'Generating code coverage report in JSONL format ... ';

            $reportFacade->renderJsonl($arguments->jsonl());

            print 'done' . PHP_EOL;
        }

        if ($arguments->text() !== null) {
            print 'Generating code coverage report in text format ... ';

            $reportFacade->renderText($arguments->text(), Thresholds::default());

            print 'done' . PHP_EOL;
        }

        if ($arguments->xml() !== null) {
            print 'Generating code coverage report in XML format ... ';

            $reportFacade->renderXml($arguments->xml());

            print 'done' . PHP_EOL;
        }

        return 0;
    }

    /**
     * @param list<non-empty-string> $files
     */
    private function warnAboutFilesThatWereNotFound(array $files, string $basePath, bool $sourceIsConfigured): void
    {
        if ($files === []) {
            return;
        }

        printf(
            'Warning: The code coverage data of %d file%s is not part of the reports because %s not found:' . PHP_EOL . PHP_EOL,
            count($files),
            count($files) === 1 ? '' : 's',
            count($files) === 1 ? 'this file was' : 'these files were',
        );

        foreach (array_slice($files, 0, self::MAXIMUM_NUMBER_OF_FILES_LISTED_IN_WARNING) as $file) {
            print '  ' . $file . PHP_EOL;
        }

        if (count($files) > self::MAXIMUM_NUMBER_OF_FILES_LISTED_IN_WARNING) {
            printf(
                '  (and %d more)' . PHP_EOL,
                count($files) - self::MAXIMUM_NUMBER_OF_FILES_LISTED_IN_WARNING,
            );
        }

        print PHP_EOL;

        if ($sourceIsConfigured) {
            printf(
                'The path configured using --source is "%s". Is this where the source code is located?' . PHP_EOL . PHP_EOL,
                $basePath,
            );

            return;
        }

        printf(
            'The base path of the merged code coverage data is "%s". Use --source when the source code is located somewhere else.' . PHP_EOL . PHP_EOL,
            $basePath,
        );
    }
}
