--TEST--
phpcov merge --text /tmp/file <directory with .cov file that was written without serialization format information>
--FILE--
<?php declare(strict_types=1);
require __DIR__ . '/../../../../vendor/autoload.php';

$covDir = sys_get_temp_dir() . '/phpcov_merge_' . uniqid();
mkdir($covDir);

file_put_contents(
    $covDir . '/legacy.cov',
    '<?php' . PHP_EOL .
    "return \\unserialize(<<<'END_OF_COVERAGE_SERIALIZATION'" . PHP_EOL .
    serialize([]) . PHP_EOL .
    'END_OF_COVERAGE_SERIALIZATION' . PHP_EOL .
    ');',
);

$tmp = tempnam(sys_get_temp_dir(), __FILE__);

$_SERVER['argv'][1] = 'merge';
$_SERVER['argv'][2] = '--text';
$_SERVER['argv'][3] = $tmp;
$_SERVER['argv'][4] = $covDir;

var_dump((new SebastianBergmann\PHPCOV\Application)->run($_SERVER['argv']));

unlink($tmp);

array_map('unlink', glob($covDir . '/*.cov'));
rmdir($covDir);
--EXPECTF--
phpcov %s by Sebastian Bergmann.

The file cannot be read by phpcov %s, which reads serialization format 5 (phpunit/php-code-coverage 14.6.0 and newer).

No serialization format information, written by phpunit/php-code-coverage 14.1.2 or older:
  %slegacy.cov
Use the version of phpcov that was released for the version of phpunit/php-code-coverage that wrote this file: phpcov 13.0.0 for 14.0.0 to 14.1.2, phpcov 12 for 13, phpcov 11 for 12, phpcov 10 for 11, phpcov 9 for 10, phpcov 8 for 9.
int(255)
