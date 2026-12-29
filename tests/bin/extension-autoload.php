<?php

declare(strict_types=1);

use Tests\Support\AffectedTests\ExtensionPackage;

$root = dirname(__DIR__, 2);
$loader = require $root.'/vendor/autoload.php';
$name = (string) getenv('JOURNAL_EXTENSION_PACKAGE');
$path = (string) getenv('JOURNAL_EXTENSION_PATH');

ExtensionPackage::named($root, $name, $path)->registerAutoload($loader);
