<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Events\AgentContainerStopped;
use App\Engine\Shell\Commands\HoldProcess\HoldProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartReader;

/**
 * Stops the background processes of an agent whose container is gone, and holds those that stay on for a new one.
 */
final readonly class StopProcessesOfContainer
{
    public function __construct(private CommandBus $commands, private ProcessStartReader $starts) {}

    /**
     * Marks each background process that still ran in the container as stopped, also one of a native child there; one
     * that stays on waits for the new container instead. One that runs elsewhere goes on.
     */
    public function handle(AgentContainerStopped $stopped): void
    {
        $running = Process::query()->pendingInBackground()->onMachineOf($stopped->actorId)->oldest('status')->get();
        $inContainer = $running->filter($this->endsWithContainer(...));

        foreach ($inContainer as $process) {
            $this->commands->dispatchAfterCommit($this->commandFor($process, $stopped));
        }
    }

    /**
     * What happens to the process of the gone container.
     *
     * @param  Process  $process
     * @param  AgentContainerStopped  $stopped
     * @return Command<mixed>
     */
    private function commandFor(Process $process, AgentContainerStopped $stopped): Command
    {
        if ($stopped->isReplaced && $process->type->staysOn()) {
            return new HoldProcessCommand($process->id);
        }

        return new StopProcessCommand($process->id, StopReason::ContainerGone);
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
