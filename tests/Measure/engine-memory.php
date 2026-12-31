<?php

declare(strict_types=1);

use App\Engine\Dispatching\JournalEngine;
use App\Engine\Dispatching\Offers;
use App\Engine\Dispatching\Signal;
use App\Engine\Dispatching\WaitingWork;
use App\Engine\Dispatching\WaitingWorkWriter;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Tests\Engine\Fixtures\Dispatching\Dispatchers\WorkerDispatcher;

/*
 * Plays the engine or its receivers in a container of a trial journal, for engine-memory.sh.
 * php engine-memory.php <engine|receive|reset> <dispatchers>
 */

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $mode, $count] = $argv;

require __DIR__.'/Dispatchers/WorkerDispatcher.php';

$keys = array_map(static fn (int $number): string => sprintf('dispatching.worker%02d', $number), range(1, (int) $count));

if ($mode === 'reset') {
    DB::table('dispatcher_statuses')->where('key', 'like', 'dispatching.%')->delete();

    exit(0);
}

if ($mode === 'engine') {
    $engine = $app->make(JournalEngine::class);

    foreach ($keys as $key) {
        $engine->registerDispatcher(WorkerDispatcher::class, $key);
    }

    pcntl_async_signals(true);
    pcntl_signal(SIGTERM, $engine->stop(...));

    $engine->run();

    exit(0);
}

$offers = $app->make(Offers::class);
$writer = $app->make(WaitingWorkWriter::class);

while (DB::table('dispatcher_statuses')->whereIn('key', $keys)->count() < count($keys)) {
    Sleep::for(100)->milliseconds();
}

foreach ($keys as $key) {
    $offers->announce($key, 1);
    $writer->arrived($key);
}

while (true) {
    $open = DB::table('dispatcher_statuses')->whereIn('key', $keys)->whereNotNull('outstanding')->get();

    foreach ($open as $status) {
        $offers->take(new Signal(new WaitingWork(
            key: $status->key,
            generation: (int) $status->offer_generation,
            revision: (int) $status->revision,
            offer: (int) $status->outstanding,
            isEnabled: true,
            isDue: true,
            isForPerson: false,
            hasOutstandingOffer: false,
            places: 1,
        )));
    }

    Sleep::for(10)->milliseconds();
}
