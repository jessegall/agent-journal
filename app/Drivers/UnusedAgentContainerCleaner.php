<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnLock;
use Carbon\CarbonImmutable;

/**
 * Stops, once a minute, each container of an agent that still runs while its agent is offline without an open turn. Such
 * a container is left when its agent was deleted, or when it could not be stopped the moment its agent went offline.
 */
final readonly class UnusedAgentContainerCleaner
{
    /**
     * How long ago a container is made at least before it is looked at, as its agent comes online only after its start.
     */
    private const int MINUTES_OLD = 5;

    public function __construct(
        private DockerService $docker,
        private DriverLauncher $launcher,
        private PresenceReader $presences,
        private TurnLock $lock,
    ) {}

    /**
     * Stops the containers nobody uses, each while its agent's turn lock is held, so no new turn can start in between.
     */
    public function __invoke(): void
    {
        $made = CarbonImmutable::now()->subMinutes(self::MINUTES_OLD);

        foreach ($this->docker->containers() as $container) {
            if (! $container->isRunning() || ! $container->isMadeBefore($made)) {
                continue;
            }

            foreach ($container->actorId()->filter($this->isUnused(...)) as $actorId) {
                $this->stopContainerOf($actorId);
            }
        }
    }

    /**
     * Stops the agent's container when nobody uses it still while its turn lock is held. One that fails holds up no
     * other.
     */
    private function stopContainerOf(string $actorId): void
    {
        if (! $this->lock->hasTaken($actorId)) {
            return;
        }

        try {
            if ($this->isUnused($actorId)) {
                rescue(fn () => $this->launcher->stopAgentContainer($actorId));
            }
        } finally {
            $this->lock->release($actorId);
        }
    }

    /**
     * Whether the agent is offline and has no run open.
     */
    private function isUnused(string $actorId): bool
    {
        return ! $this->presences->isOnline($actorId) && DriverRun::query()->openOfActor($actorId)->doesntExist();
    }
}
