<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Presence\Events\ActorPresenceUpdated;

/**
 * Stops an actor's agent container when the actor goes offline.
 */
final readonly class StopOfflineAgentContainer
{
    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Stops the container of an actor that went offline.
     */
    public function handle(ActorPresenceUpdated $updated): void
    {
        if (! $updated->isOnline) {
            $this->launcher->stopAgentContainer($updated->actorId);
        }
    }
}
