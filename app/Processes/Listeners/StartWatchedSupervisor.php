<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessRunWatched;
use App\Processes\Watched\WatchedProcessService;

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
