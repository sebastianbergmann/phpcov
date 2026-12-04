--TEST--
phpcov merge --text /tmp/file <directory with .cov files that were written using different older serialization formats>
--FILE--
<?php declare(strict_types=1);
require __DIR__ . '/../../../../vendor/autoload.php';

$covDir = sys_get_temp_dir() . '/phpcov_merge_' . uniqid();
mkdir($covDir);

foreach (['a' => 4, 'b' => 3, 'c' => 4] as $name => $format) {
    file_put_contents($covDir . '/' . $name . '.cov', '<?php // phpunit/php-code-coverage serialization format ' . $format . PHP_EOL . 'return [];');
}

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

3 of 3 files cannot be read by phpcov %s, which reads serialization format 5 (phpunit/php-code-coverage 14.6.0 and newer).

Serialization format 3, written by phpunit/php-code-coverage 14.3.0 or newer, but older than 14.3.5:
  %sb.cov
Use phpcov 13.1.0 for this file, or collect code coverage with a version of phpunit/php-code-coverage that writes serialization format 5.

Serialization format 4, written by phpunit/php-code-coverage 14.3.5 or newer, but older than 14.6.0:
  %sa.cov
  %sc.cov
Use phpcov 13.1.1 to 13.2.1 for these files, or collect code coverage with a version of phpunit/php-code-coverage that writes serialization format 5.
int(255)
