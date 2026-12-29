<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\ReachableDocker;
use App\Engine\Drivers\Contracts\DriverLauncher;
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
        private IdleAgentWork $idleAgents,
        private ReachableDocker $reachable,
    ) {}

    /**
     * Stops the containers nobody uses, each while its agent's turn lock is held, so no new turn can start in between.
     * One that fails holds up no other.
     */
    public function __invoke(): void
    {
        $made = CarbonImmutable::now()->subMinutes(self::MINUTES_OLD);

        foreach ($this->reachable->listed($this->docker->containers(...)) as $container) {
            if (! $container->isRunning() || ! $container->isMadeBefore($made)) {
                continue;
            }

            foreach ($container->actorId()->filter($this->idleAgents->isIdle(...)) as $actorId) {
                $stop = fn () => $this->launcher->stopAgentContainer($actorId);

                rescue(fn () => $this->idleAgents->run($actorId, $stop));
            }
        }
    }
}
