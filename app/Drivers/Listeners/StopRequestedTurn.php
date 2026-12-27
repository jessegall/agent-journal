<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Engine\Drivers\AgentContainer;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Shell\Contracts\ProcessLauncher;

/**
 * Ends the driver of a turn in its agent's container as soon as a stop is requested, whatever the driver is doing.
 */
final readonly class StopRequestedTurn
{
    public function __construct(private ProcessLauncher $processes, private DriverRunStore $runs) {}

    /**
     * Stops the turn's driver in the agent's container when the run's driver ends a turn that way; any other driver's
     * driver stops at its next hook call, and a run the journal does not know is left alone. The container holds one
     * turn at a time, that of the agent's newest open run, so a stop of an earlier run leaves it alone.
     */
    public function handle(DriverRunStopRequested $requested): void
    {
        $filters = DriverRunFilters::byActors($requested->actorId)->open()->withMachineRun();

        $runs = $this->runs->findFirst($filters)->filter(
            static fn (DriverRunContract $open): bool => $open->id === $requested->runId,
        );

        foreach ($runs->filter(self::worksInAgentContainer(...)) as $run) {
            $this->processes->stop($run->actorId, AgentContainer::TURN_PROCESS);
        }
    }

    /**
     * Whether the run's agent works in its container, where its turn's driver is stopped.
     */
    private static function worksInAgentContainer(DriverRunContract $run): bool
    {
        return $run->worksInAgentContainer();
    }
}
