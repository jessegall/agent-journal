<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Tests\Support\AffectedTests\ExtensionAcceptance;
use Tests\Support\AffectedTests\ExtensionCheck;
use Tests\Support\AffectedTests\ExtensionGenerator;
use Tests\Support\AffectedTests\ExtensionPackage;
use Tests\Support\Extensions\WalkedExtension;

// The rules hold the facts of the whole journal while they judge an extension, as the architecture tests do.
ini_set('memory_limit', '2G');

$root = dirname(__DIR__, 2);
$shellEnvironment = $_ENV + getenv();
$loader = require $root.'/vendor/autoload.php';
$operation = $argv[1] ?? '';
$name = $argv[2] ?? '';
$source = '';
$changed = false;
$rules = [];
$isAcceptance = $operation === 'test';

// The folder of a test is read from where the command was given, which may be the package itself.
$folder = $isAcceptance ? (string) realpath($name === '' ? '.' : $name) : '';

if ($isAcceptance) {
    chdir($root);
}

try {
    foreach (array_slice($argv, 3) as $argument) {
        if (str_starts_with($argument, '--path=')) {
            $source = substr($argument, 7);
        } elseif ($argument === '--changed' && $operation === 'check') {
            $changed = true;
        } elseif (str_starts_with($argument, '--rule=') && $operation !== 'generate') {
            $rules[] = substr($argument, 7);
        } else {
            throw new RuntimeException("Unknown extension option {$argument}.");
        }
    }

    $package = $isAcceptance
        ? ExtensionPackage::at($root, $folder)
        : ExtensionPackage::named($root, $name, $source);

    $package->registerAutoload($loader);

    if ($isAcceptance) {
        putenv(WalkedExtension::PATH."={$package->path}");
    }

    $application = require $root.'/bootstrap/app.php';

    // The walk looks for pages, commands and tools of the package, so its domains run here as they do in the tests.
    if ($isAcceptance) {
        WalkedExtension::boot($application);
    }

    $application->make(Kernel::class)->bootstrap();

    restore_exception_handler();

    $generator = new ExtensionGenerator($application, $package);
    $loadedNames = array_keys($_ENV + getenv());
    $testEnvironment = $shellEnvironment + array_fill_keys($loadedNames, false);

    $status = match ($operation) {
        'check' => new ExtensionCheck($root, $package, $package->files($changed), $generator, $testEnvironment, $rules)->run(),
        'generate' => $generator->run(),
        'test' => new ExtensionAcceptance(
            $root,
            $package,
            new ExtensionCheck($root, $package, $package->files(false), $generator, $testEnvironment, $rules),
            $testEnvironment,
        )->run(),
        default => throw new RuntimeException('Choose extension:check, extension:generate or test:extension.'),
    };

    exit($status);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage()."\n");

    exit(2);
}
