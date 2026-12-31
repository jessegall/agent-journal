<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Core\Agents\Commands\StopStartedAgents\StopStartedAgentsCommand;

/**
 * Stops the agents below an agent whose turn somebody stopped.
 */
final readonly class StopStartedAgentsWithTurn
{
    public function __construct(private CommandBus $commands) {}

    /**
     * A pause, such as the stop of an agent below, goes no further.
     */
    public function handle(DriverRunStopRequested $requested): void
    {
        if ($requested->work === StoppedWork::Ended) {
            $this->commands->dispatch(new StopStartedAgentsCommand($requested->actorId));
        }
    }
}
