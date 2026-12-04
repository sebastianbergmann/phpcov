--TEST--
phpcov patch-coverage with coverage file that was written using an older serialization format
--FILE--
<?php declare(strict_types=1);
require __DIR__ . '/../../../../vendor/autoload.php';

$tmp = tempnam(sys_get_temp_dir(), __FILE__);
file_put_contents($tmp, '<?php // phpunit/php-code-coverage serialization format 4' . PHP_EOL . 'return [];');

$_SERVER['argv'][1] = 'patch-coverage';
$_SERVER['argv'][2] = $tmp;
$_SERVER['argv'][3] = __DIR__ . '/../../../fixture/example/patch';

var_dump((new SebastianBergmann\PHPCOV\Application)->run($_SERVER['argv']));

unlink($tmp);
--EXPECTF--
phpcov %s by Sebastian Bergmann.

The file cannot be read by phpcov %s, which reads serialization format 5 (phpunit/php-code-coverage 14.6.0 and newer).

Serialization format 4, written by phpunit/php-code-coverage 14.3.5 or newer, but older than 14.6.0:
  %s
Use phpcov 13.1.1 to 13.2.1 for this file, or collect code coverage with a version of phpunit/php-code-coverage that writes serialization format 5.
int(255)
