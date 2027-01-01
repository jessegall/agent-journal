<?php

declare(strict_types=1);

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Illuminate\Contracts\Console\Kernel;
use Tests\Support\AffectedTests\ExtensionAcceptance;
use Tests\Support\AffectedTests\ExtensionAffected;
use Tests\Support\AffectedTests\ExtensionCheck;
use Tests\Support\AffectedTests\ExtensionGenerator;
use Tests\Support\AffectedTests\ExtensionPackage;
use Tests\Support\Extensions\WalkedExtension;
use Tests\Support\TimeLimits\TimeLimitExtension;

// The rules hold the facts of the whole journal while they judge an extension, as the architecture tests do.
ini_set('memory_limit', '2G');

$root = dirname(__DIR__, 2);
$shellEnvironment = $_ENV + getenv();
require $root.'/vendor/autoload.php';
$operation = $argv[1] ?? '';
$name = $argv[2] ?? '';
$source = '';
$changed = false;
$rules = [];
$isAcceptance = $operation === 'test';
$arguments = array_slice($argv, 3);
$isUntimed = false;
$isAffected = false;
$since = new None();

// A package's own script names no folder, so an option may stand first.
if ($isAcceptance && str_starts_with($name, '--')) {
    $name = '';
    $arguments = array_slice($argv, 2);
}

// The quick check walks nothing: it runs the tests nearest the change.
$isWalk = $isAcceptance && ! in_array('--affected', $arguments, true);

// The folder of a test is read from where the command was given, which may be the package itself.
$folder = $isAcceptance ? (string) realpath($name === '' ? '.' : $name) : '';

if ($isAcceptance) {
    chdir($root);
}

try {
    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--path=')) {
            $source = substr($argument, 7);
        } elseif ($argument === '--changed' && $operation === 'check') {
            $changed = true;
        } elseif ($argument === '--without-time-limit' && $operation !== 'generate') {
            $isUntimed = true;
        } elseif ($argument === '--affected' && $isAcceptance) {
            $isAffected = true;
        } elseif (str_starts_with($argument, '--since=') && ! $isWalk) {
            $since = new Some(substr($argument, 8));
        } elseif (str_starts_with($argument, '--rule=') && $operation !== 'generate') {
            $rules[] = substr($argument, 7);
        } else {
            throw new RuntimeException("Unknown extension option {$argument}.");
        }
    }

    $package = $isAcceptance
        ? ExtensionPackage::at($root, $folder)
        : ExtensionPackage::named($root, $name, $source);

    $package->registerAutoload();

    if ($isWalk) {
        putenv(WalkedExtension::PATH."={$package->path}");
    }

    $application = require $root.'/bootstrap/app.php';

    // The walk looks for pages, commands and tools of the package, so its domains run here as they do in the tests.
    if ($isWalk) {
        WalkedExtension::boot($application);
    }

    $application->make(Kernel::class)->bootstrap();

    restore_exception_handler();

    $generator = new ExtensionGenerator($application, $package);
    $loadedNames = array_keys($_ENV + getenv());
    $testEnvironment = $shellEnvironment + array_fill_keys($loadedNames, false);
    // Only the option switches the limits off, never what a shell happens to hold.
    $testEnvironment[TimeLimitExtension::SWITCHED_OFF] = $isUntimed ? 'yes' : false;

    $checkOf = static fn (array $files): ExtensionCheck => new ExtensionCheck($root, $package, $files, $generator, $testEnvironment, $rules);

    $status = $isAffected ? new ExtensionAffected($root, $package, $since)->run($checkOf) : match ($operation) {
        'check' => $checkOf($package->files($changed))->run(),
        'generate' => $generator->run(),
        'test' => new ExtensionAcceptance(
            $root,
            $package,
            $checkOf($package->files(false)),
            $testEnvironment,
        )->run(),
        default => throw new RuntimeException('Choose extension:check, extension:generate or test:extension.'),
    };

    if ($isUntimed) {
        fwrite(STDOUT, "Without the time limit, this proves nothing for a merge.\n");
    }

    exit($status);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage()."\n");

    exit(2);
}
