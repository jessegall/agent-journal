<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Events\AgentContainerStarted;
use App\Engine\Shell\Commands\RestartProcess\RestartProcessCommand;
use App\Engine\Shell\Models\Process;

/**
 * Starts the processes that stay on again in the new container of their agent.
 */
final readonly class RestartHeldProcesses
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Restarts each process that waits for this container.
     */
    public function handle(AgentContainerStarted $started): void
    {
        $held = Process::query()->awaitingContainer()->onMachineOf($started->actorId)->oldest('id')->get();

        foreach ($held as $process) {
            $this->commands->dispatchAfterCommit(new RestartProcessCommand($process->id));
        }
    }
}
