<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;

/**
 * Stops an actor's agent container when the actor goes offline.
 */
final readonly class StopOfflineAgentContainer
{
    public function __construct(private DriverLauncher $launcher, private DriverRunStore $runs) {}

    /**
     * Stops the container of an agent that went offline, when its newest run's driver works in one; a user or an agent
     * on the user's machine has no container to stop.
     */
    public function handle(ActorPresenceWentOffline $offline): void
    {
        $runs = $this->runs->findFirst(DriverRunFilters::byActors($offline->actorId)->withMachineRun());

        foreach ($runs->filter(self::worksInAgentContainer(...)) as $run) {
            $this->launcher->stopAgentContainer($run->actorId);
        }
    }

    /**
     * Whether the run's agent works in its container.
     */
    private static function worksInAgentContainer(DriverRunContract $run): bool
    {
        return $run->worksInAgentContainer();
    }
}
