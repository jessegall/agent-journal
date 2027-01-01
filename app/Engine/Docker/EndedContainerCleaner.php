<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\ContainerExtension;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

/**
 * Removes, once a minute, the containers of work that broke off before it removed its own. Such a container holds its
 * volumes, so they could never be deleted.
 */
final readonly class EndedContainerCleaner
{
    /**
     * How long a container may be ended before it counts as left behind; work reads what it printed right after its end.
     */
    private const int WAITING_MINUTES = 5;

    /**
     * Where the containers that are ended stand, with when a round first saw each so.
     */
    private const string ENDED_KEY = 'docker.ended-containers';

    private const int KEPT_SECONDS = 3600;

    public function __construct(
        private DockerService $docker,
        private Journal $journal,
        private Repository $cache,
        private ReachableDocker $reachable,
        private InstallationId $installation,
    ) {}

    /**
     * Removes this installation's temporary containers and those of its agents whose work is over for longer than the
     * waiting time. The one list of Docker says how each stands, so the number of containers costs no further
     * request. One that cannot be removed holds up none of the others.
     */
    public function __invoke(): void
    {
        $time = CarbonImmutable::now()->subMinutes(self::WAITING_MINUTES);
        $seenBefore = $this->cache->get(self::ENDED_KEY, []);
        $seen = [];
        $installationId = $this->installation->value();

        foreach ($this->reachable->listed($this->docker->containers(...)) as $container) {
            if (! $container->isOfOneRun() || ! $container->isOfInstallation($installationId)) {
                continue;
            }

            if ($container->isEnded()) {
                $seen[$container->id] = $seenBefore[$container->id] ?? CarbonImmutable::now()->getTimestamp();
            }

            $endedAt = Option::fromArraysValue($seen, $container->id);

            if ($container->isLeftBehind($time, $endedAt)) {
                rescue(fn () => $this->remove($container));
            }
        }

        if ($seen !== $seenBefore) {
            $this->cache->put(self::ENDED_KEY, $seen, self::KEPT_SECONDS);
        }
    }

    /**
     * Removes the container, after each domain let go of what an agent's container used.
     */
    private function remove(ContainerSummary $container): void
    {
        if ($container->actorId()->isDefined()) {
            foreach ($this->journal->extensions()->implementing(ContainerExtension::class)->make() as $extension) {
                $extension->beforeRemoval($container->id);
            }
        }

        $this->docker->removeContainer($container->id);
    }
}
