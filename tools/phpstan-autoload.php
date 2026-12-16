<?php
// Autoloader of the Mautic to analyse against, without its own PHP parser: that of Mautic 5 breaks the one in PHPStan.
$loader = require '/app/' . getenv('COMPOSER_VENDOR_DIR') . '/autoload.php';
$loader->setPsr4('PhpParser\\', []);
