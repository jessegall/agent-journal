<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Tests\Support\AffectedTests\ExtensionCheck;
use Tests\Support\AffectedTests\ExtensionGenerator;
use Tests\Support\AffectedTests\ExtensionPackage;

$root = dirname(__DIR__, 2);
$shellEnvironment = $_ENV + getenv();
$loader = require $root.'/vendor/autoload.php';
$operation = $argv[1] ?? '';
$name = $argv[2] ?? '';
$source = '';
$changed = false;

try {
    foreach (array_slice($argv, 3) as $argument) {
        if (str_starts_with($argument, '--path=')) {
            $source = substr($argument, 7);
        } elseif ($argument === '--changed' && $operation === 'check') {
            $changed = true;
        } else {
            throw new RuntimeException("Unknown extension option {$argument}.");
        }
    }

    $package = ExtensionPackage::named($root, $name, $source);
    $package->registerAutoload($loader);

    $application = require $root.'/bootstrap/app.php';
    $application->make(Kernel::class)->bootstrap();
    restore_exception_handler();
    $generator = new ExtensionGenerator($application, $package);
    $loadedNames = array_keys($_ENV + getenv());
    $testEnvironment = $shellEnvironment + array_fill_keys($loadedNames, false);

    $status = match ($operation) {
        'check' => new ExtensionCheck($root, $package, $package->files($changed), $generator, $testEnvironment)->run(),
        'generate' => $generator->run(),
        default => throw new RuntimeException('Choose extension:check or extension:generate.'),
    };

    exit($status);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage()."\n");

    exit(2);
}
