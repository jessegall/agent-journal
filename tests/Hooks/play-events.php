<?php

declare(strict_types=1);

/*
 * Plays a recording of journal:record-events on the second journal of play-events.sh, from its playback container:
 *   php tests/Hooks/play-events.php play <recording> <report> <name of the recording> [<earlier report>]
 *   php tests/Hooks/play-events.php compare <earlier report> <report>
 * A failure is told by its class and place alone, as its message may hold private texts.
 */

use App\Engine\Shell\Contracts\ProcessLauncher;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Redis\Factory;
use Tests\Hooks\Counting\CountWorkProvider;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Hooks\Counting\WorkReadings;
use Tests\Hooks\EventComparison;
use Tests\Hooks\EventPlayer;
use Tests\Hooks\EventRecording;
use Tests\Hooks\EventReport;
use Tests\Support\Journal\QuietProcessLauncher;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$read = static fn (string $file): array => json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

[, $work] = $_SERVER['argv'];

if ($work === 'compare') {
    [, , $before, $now] = $_SERVER['argv'];

    echo new EventComparison($read($before), $read($now))->text();

    return;
}

try {
    [, , $file, $kept, $name] = $_SERVER['argv'];

    $application = require $root.'/bootstrap/app.php';
    $application->make(Kernel::class)->bootstrap();

    // No program of an agent starts, and nothing sent to the open pages leaves this one.
    $application->instance(ProcessLauncher::class, new QuietProcessLauncher());

    $application->make('config')->get('broadcasting.connections.reverb.client_options.handler')
        ->setHandler(static fn () => Create::promiseFor(new Response(200, [], '{}')));

    // A pop of an empty queue waits for nothing.
    foreach (array_column(EventPlayer::QUEUES, 0) as $connection) {
        $application->make('config')->set("queue.connections.{$connection}.block_for", null);
    }

    $provider = $application->getProvider(CountWorkProvider::class);
    $redis = $application->make(Factory::class)->connection();

    $redis->del(WorkCounts::KEY);

    $played = new EventPlayer($application, $provider->counts())->play(EventRecording::fromFile($file));

    $provider->writeDown();

    $now = [
        ...$played,
        'recording' => $name,
        'peakMemory' => memory_get_peak_usage(true),
        'work' => WorkReadings::grouped(array_map(intval(...), $redis->hgetall(WorkCounts::KEY))),
    ];

    file_put_contents($kept, json_encode($now, JSON_THROW_ON_ERROR));

    echo new EventReport($now, isset($_SERVER['argv'][5]) ? $read($_SERVER['argv'][5]) : [])->text();
} catch (Throwable $failure) {
    fwrite(STDERR, sprintf("%s at %s:%d\n", $failure::class, basename($failure->getFile()), $failure->getLine()));

    // The frames alone, as the words of a failure may name private texts.
    foreach (array_slice($failure->getTrace(), 0, 12) as $frame) {
        fwrite(STDERR, sprintf("  %s:%d\n", basename($frame['file'] ?? 'none'), $frame['line'] ?? 0));
    }

    exit(1);
}
