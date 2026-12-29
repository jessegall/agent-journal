<?php

declare(strict_types=1);

use Tests\Support\Subjects\TestSubjectGuard;

/*
 * Runs the tests of the paths it is given in one parallel run: no path runs every test, and several paths run through
 * one temporary configuration that lists them all.
 *
 *   composer test:run
 *   composer test:run -- tests/Machinery/Hooks
 *   composer test:run -- tests/Drivers/Claude/HookProtocolTest.php tests/Install/UpdateScriptTest.php
 */
$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';
require __DIR__.'/test-runs.php';

$environment = [
    ...getenv(),
    'APP_ENV' => 'testing',
];
$arguments = array_slice($_SERVER['argv'] ?? [], 1);
$paths = array_values(array_filter($arguments, fn (string $argument) => ! str_starts_with($argument, '-')));

if ($paths === []) {
    try {
        new TestSubjectGuard($root)->verify();
    } catch (RuntimeException $refused) {
        fwrite(STDERR, $refused->getMessage().PHP_EOL);

        exit(1);
    }
}

$options = array_values(array_filter($arguments, str_starts_with(?, '-')));
$processes = processesFor($options);
$remainingOptions = array_values(array_filter($options, fn (string $option) => ! str_starts_with($option, '--processes=')));
$command = [
    'php',
    'artisan',
    'test',
    '--parallel',
    "--processes={$processes}",
    ...PARALLEL_RUNNER_OPTIONS,
    ...$remainingOptions,
];
$heldDatabases = prepareWorkerDatabases($root, $environment, $processes);

if (count($paths) <= 1) {
    exit((int) run([...$command, ...$paths], $environment, $root, false));
}

$configuration = configurationFor($root, $paths);
$exitCode = (int) run([...$command, "--configuration={$configuration}"], $environment, $root, false);
@unlink($configuration);
exit($exitCode);
