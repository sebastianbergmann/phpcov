--TEST--
phpcov merge --text /tmp/file <directory with .cov file that was written using a newer serialization format>
--FILE--
<?php declare(strict_types=1);
require __DIR__ . '/../../../../vendor/autoload.php';

$covDir = sys_get_temp_dir() . '/phpcov_merge_' . uniqid();
mkdir($covDir);

file_put_contents($covDir . '/newer.cov', '<?php // phpunit/php-code-coverage serialization format 999' . PHP_EOL . 'return [];');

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

Serialization format 999, which is newer than the formats this version of phpcov knows:
  %snewer.cov
Use a newer version of phpcov for this file.
int(255)
