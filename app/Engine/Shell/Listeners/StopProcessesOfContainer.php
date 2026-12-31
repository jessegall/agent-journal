<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Events\AgentContainerStopped;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartReader;

/**
 * Stops the background processes of an agent whose container is gone.
 */
final readonly class StopProcessesOfContainer
{
    public function __construct(private CommandBus $commands, private ProcessStartReader $starts) {}

    /**
     * Marks each background process that still ran in the container as stopped, also one of a native child there. One
     * whose driver runs it elsewhere, such as on the user's machine, goes on, and one that did not begin yet starts in
     * the next container.
     */
    public function handle(AgentContainerStopped $stopped): void
    {
        $running = Process::query()->pendingInBackground()->onMachineOf($stopped->actorId)->oldest('status')->get();
        $inContainer = $running->filter($this->endsWithContainer(...));

        foreach ($inContainer as $process) {
            $this->commands->dispatchAfterCommit(new StopProcessCommand($process->id, StopReason::ContainerGone));
        }
    }

    /**
     * Whether the process began in the agent's container, as its run says.
     */
    private function endsWithContainer(Process $process): bool
    {
        return ! $process->isPlaced()
            && $process->worksInAgentContainer()
            && $this->starts->isHandedOver($process);
    }
}
