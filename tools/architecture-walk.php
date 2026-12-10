<?php

declare(strict_types=1);

/*
 * Walks every architecture rule over the project once, filling the shared fact cache, in several walkers that take
 * the batches from one queue. php tools/architecture-walk.php [walkers]   (default 6)
 * Each walker is this script run with --walker=<number>; the walk run's id reaches them as WALK_RUN.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Process\InvokedProcessPool;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Deprecated\Support\ScanCache\FactCache;

require __DIR__.'/../vendor/autoload.php';

ini_set('memory_limit', '1G');

$walker = null;
$walkers = 6;
$isQuiet = in_array('--quiet', $argv, true);

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--walker=')) {
        $walker = substr($argument, strlen('--walker='));
    } elseif (ctype_digit($argument)) {
        $walkers = (int) $argument;
    }
}

if ($walker !== null) {
    putenv("WALK_WORKER={$walker}");
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Walkers that cannot share the fact cache would each walk everything into their own memory: refuse that.
if (! FactCache::isShared()) {
    fwrite(STDERR, "The fact cache in Redis cannot be reached, so the walkers cannot share their work.\n");

    exit(1);
}

if ($walker !== null) {
    ArchitectureTester::walk();

    exit(0);
}

$run = bin2hex(random_bytes(8));
$started = microtime(true);

/** @var InvokedProcessPool $running */
$running = Process::pool(static function (Pool $pool) use ($walkers, $run): void {
    foreach (range(1, $walkers) as $number) {
        $pool->as("walker {$number}")->path(dirname(__DIR__))->forever()->env(['WALK_RUN' => $run])
            ->command([PHP_BINARY, 'tools/architecture-walk.php', "--walker={$number}"]);
    }
})->start(static function (string $type, string $output, string $walker) use ($isQuiet): void {
    // Every walker's progress shows as it comes, so a walk run alone is never silent; a run that follows the progress
    // file already shows it.
    if (! $isQuiet) {
        fwrite($type === 'err' ? STDERR : STDOUT, $output);
    }
});

// A stop of the run stops every walker before this script ends.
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

$failed = $results->collect()->filter(static fn ($result) => $result->failed());

foreach ($failed as $name => $result) {
    $said = trim($result->errorOutput().$result->output());
    fwrite(STDERR, "{$name} failed: {$said}\n");
}

$seconds = round(microtime(true) - $started, 1);
echo "Architecture walk: {$walkers} walkers done in {$seconds}s\n";

exit($failed->isEmpty() ? 0 : 1);
