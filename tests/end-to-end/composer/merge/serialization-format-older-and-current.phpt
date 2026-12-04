--TEST--
phpcov merge --text /tmp/file <directory with .cov files of which one was written using an older serialization format>
--FILE--
<?php declare(strict_types=1);
require __DIR__ . '/../../../../vendor/autoload.php';

$covDir = sys_get_temp_dir() . '/phpcov_merge_' . uniqid();
mkdir($covDir);

(new SebastianBergmann\CodeCoverage\Serialization\Serializer)->write(
    $covDir . '/current.cov',
    (new SebastianBergmann\CodeCoverage\Serialization\Unserializer)->unserialize(
        __DIR__ . '/../../../fixture/example/coverage/testGreetsWorld.cov',
    ),
);

file_put_contents($covDir . '/older.cov', '<?php // phpunit/php-code-coverage serialization format 4' . PHP_EOL . 'return [];');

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

1 of 2 files cannot be read by phpcov %s, which reads serialization format 5 (phpunit/php-code-coverage 14.6.0 and newer).

Serialization format 4, written by phpunit/php-code-coverage 14.3.5 or newer, but older than 14.6.0:
  %solder.cov
Use phpcov 13.1.1 to 13.2.1 for this file, or collect code coverage with a version of phpunit/php-code-coverage that writes serialization format 5.
int(255)
