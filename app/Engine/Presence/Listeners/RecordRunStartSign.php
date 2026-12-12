<?php

declare(strict_types=1);

namespace App\Engine\Presence\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Sessions\Events\DriverRunStarted;

/**
 * Records a sign of the agent whose turn starts, so it is online before its program's first hook.
 */
final readonly class RecordRunStartSign
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the sign of the run's agent.
     */
    public function handle(DriverRunStarted $started): void
    {
        $this->commands->dispatch(new RecordActorPresenceCommand($started->actorId));
    }
}
