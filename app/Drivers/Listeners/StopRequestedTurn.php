<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Drivers\AgentContainer;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessLauncher;

/**
 * Ends the program of a turn in its agent's container as soon as a stop is requested, whatever the program is doing.
 */
final readonly class StopRequestedTurn
{
    public function __construct(private ProcessLauncher $processes) {}

    /**
     * Stops the turn's program in the agent's container when the run's driver ends a turn that way; any other driver's
     * program stops at its next hook call, and a run the journal does not know is left alone.
     */
    public function handle(DriverRunStopRequested $requested): void
    {
        $runs = DriverRun::query()->whereKey($requested->runId)->option();

        foreach ($runs->filter(self::stopsTurnInContainer(...)) as $run) {
            $this->processes->stop($run->actor_id, AgentContainer::TURN_PROCESS);
        }
    }

    /**
     * Whether the run's driver ends a turn by stopping its program in the agent's container.
     */
    private static function stopsTurnInContainer(DriverRun $run): bool
    {
        return $run->driver::stopsTurnInContainer();
    }
}
