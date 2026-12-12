<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Drivers\AgentContainer;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Shell\Contracts\ProcessLauncher;

/**
 * Ends the program of a turn in its agent's container as soon as a stop is requested, whatever the program is doing.
 */
final readonly class StopRequestedTurn
{
    public function __construct(private ProcessLauncher $processes) {}

    /**
     * Stops the turn's program; an agent in a terminal has no container, and stops at its next hook call.
     */
    public function handle(DriverRunStopRequested $requested): void
    {
        $this->processes->stop($requested->actorId, AgentContainer::TURN_PROCESS);
    }
}
