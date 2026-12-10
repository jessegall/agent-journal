<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Processes\Events\ProcessRunWatched;
use App\Deprecated\Processes\Watched\WatchedProcessService;

/**
 * Starts the supervisor of a run an agent started with start_process, once the run is committed.
 *
 * @deprecated
 */
final readonly class StartWatchedSupervisor implements Listener
{
    public function __construct(private WatchedProcessService $watched) {}

    public function handle(ProcessRunWatched $event): void
    {
        $this->watched->startSupervisor($event->runId);
    }
}
