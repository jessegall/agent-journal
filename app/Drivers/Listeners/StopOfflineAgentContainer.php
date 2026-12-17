<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Presence\Events\ActorPresenceUpdated;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Stops an actor's agent container when the actor goes offline.
 */
final readonly class StopOfflineAgentContainer
{
    public function __construct(private ProgramLauncher $launcher, private DriverRunStore $runs) {}

    /**
     * Stops the container of an agent that went offline, when its newest run's driver works in one; a user or an agent
     * on the user's machine has no container to stop.
     */
    public function handle(ActorPresenceUpdated $updated): void
    {
        if ($updated->isOnline) {
            return;
        }

        $runs = $this->runs->newestRunOf($updated->actorId)->filter(self::worksInAgentContainer(...));

        foreach ($runs as $run) {
            $this->launcher->stopAgentContainer($run->actor_id);
        }
    }

    /**
     * Whether the run's agent works in its container.
     */
    private static function worksInAgentContainer(DriverRun $run): bool
    {
        return $run->driver::worksInAgentContainer();
    }
}
