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
     * Marks each background process that still ran in the container as stopped; a process whose driver runs it
     * elsewhere, such as on the user's machine, goes on.
     */
    public function handle(AgentContainerStopped $stopped): void
    {
        $running = Process::query()->pendingInBackground()->forActor($stopped->actorId)->oldest('status')->get();
        $inContainer = $running->filter(self::endsWithContainer(...));

        foreach ($inContainer as $process) {
            $this->commands->dispatchAfterCommit(new StopProcessCommand($process->id));
        }
    }

    /**
     * Whether the process ran in the agent's container, as its driver says.
     */
    private static function endsWithContainer(Process $process): bool
    {
        return $process->driver::worksInAgentContainer();
    }
}
