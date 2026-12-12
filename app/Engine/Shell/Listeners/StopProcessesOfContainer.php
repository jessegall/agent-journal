<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Events\AgentContainerStopped;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Models\Process;

/**
 * Stops the background processes of an agent whose container is gone.
 */
final readonly class StopProcessesOfContainer
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Marks each background process that still ran in the container as stopped.
     */
    public function handle(AgentContainerStopped $stopped): void
    {
        $running = Process::query()->runningInBackground()->ofActor($stopped->actorId)->get();

        foreach ($running as $process) {
            $this->commands->dispatchAfterCommit(new StopProcessCommand($process->id));
        }
    }
}
