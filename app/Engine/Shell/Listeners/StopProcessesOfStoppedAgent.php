<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;

/**
 * Stops the background work of an agent when somebody stops its turn, also what an earlier turn of it started.
 */
final readonly class StopProcessesOfStoppedAgent
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Stops all that waits in the line first, so none of it starts when a running one ends. What ended in the meantime is
     * left as it is.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        foreach (Process::query()->pendingWithRunsOf($stop->actorId)->get() as $process) {
            try {
                $this->commands->dispatch(new StopProcessCommand($process->id, StopReason::AgentStopped));
            } catch (ProcessRefused) {
                continue;
            }
        }
    }
}
