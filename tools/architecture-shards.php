<?php

declare(strict_types=1);

/*
 * Runs the architecture tests in shards: one PHPUnit process per shard, each taking every n-th rule and tool, as a test
 * runner would give the one test class to one process. The shards are as many as the project's test runs start workers
 * for so many tests, each on its own copy of the migrated test database. Each finished test shows live through the
 * progress file; at the end every shard's failures and the ten slowest tests are printed.
 *   php tools/architecture-shards.php [phpunit arguments...]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Process\InvokedProcessPool;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;
use Tests\Architecture\Engine\ArchitectureTester;

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../tests/bin/test-runs.php';

$phpunitArguments = array_values(array_filter(array_slice($argv, 1), static fn (string $argument): bool => $argument !== '--'));

// The architecture test is the one file every run reads, unless the run names another.
$namesFile = array_filter($phpunitArguments, static fn (string $argument): bool => str_ends_with($argument, '.php')) !== [];
$phpunitArguments = $namesFile ? $phpunitArguments : [
    ...$phpunitArguments,
    'tests/Architecture/ArchitectureTest.php',
];

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$folder = storage_path('framework/testing');
$root = dirname(__DIR__);

// The total comes first, so a reader can show how far the run has got.
$listed = Process::path($root)->env(['APP_ENV' => 'testing', 'DB_DATABASE' => 'journal_hooks_test'])
    ->run([PHP_BINARY, 'vendor/bin/phpunit', '--list-tests', ...$phpunitArguments])->output();
$total = substr_count($listed, "\n - ");
echo "Architecture tests to run: {$total}\n";

// As many shards as a test run of so many tests starts workers, each on a fresh copy of the migrated database.
$shards = processesForTests($total);
$database = prepareWorkerDatabases($root, [
    ...getenv(),
    'APP_ENV' => 'testing',
    'DB_DATABASE' => 'journal_hooks_test',
], $shards);

/** @var InvokedProcessPool $running */
$running = Process::pool(static function (Pool $pool) use ($shards, $folder, $root, $phpunitArguments): void {
    foreach (range(1, $shards) as $number) {
        // The testing environment chooses the shard's own test database, as artisan test does for its workers.
        $environment = [
            'APP_ENV' => 'testing',
            'DB_DATABASE' => 'journal_hooks_test',
            'ARCHITECTURE_SHARD' => "{$number}/{$shards}",
            ArchitectureTester::WALKED_RUN => '1',
            'TEST_TOKEN' => (string) $number,
            'LARAVEL_PARALLEL_TESTING' => '1',
        ];
        $command = [
            PHP_BINARY,
            'vendor/bin/phpunit',
            '--log-junit',
            "{$folder}/architecture-times-{$number}.xml",
            ...$phpunitArguments,
        ];

        $pool->as("shard {$number}")->path($root)->forever()->env($environment)->command($command);
    }
})->start();

// A stop of the run stops every shard before this script ends.
pcntl_async_signals(true);

foreach ([
    SIGTERM,
    SIGINT,
    SIGHUP,
] as $signal) {
    pcntl_signal($signal, static function () use ($running): void {
        $running->stop(5);

        exit(1);
    });
}

try {
    $results = $running->wait();
} finally {
    if ($running->running()->isNotEmpty()) {
        $running->stop(5);
    }
}

$failed = false;

foreach ($results->collect() as $name => $result) {
    // Its own progress lines went to the progress file already; only what PHPUnit printed is shown here.
    $output = $result->output();
    $failed = $failed || $result->failed();
    $failures = strstr($output, "\nThere w") ?: '';
    $summary = $result->failed() ? 'failed' : 'passed';

    echo "== {$name} {$summary}\n", $failures === '' ? '' : trim($failures)."\n";
}

echo 'Architecture tests ended: '.($failed ? 'failed' : 'passed')."\n";
echo "Slowest tests:\n";
passthru(PHP_BINARY.' tools/architecture-test-times.php '.escapeshellarg($folder).'/architecture-times-*.xml');

exit($failed ? 1 : 0);
