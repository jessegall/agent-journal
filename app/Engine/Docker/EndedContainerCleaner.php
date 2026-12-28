<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\ContainerExtension;
use Carbon\CarbonImmutable;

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

    public function __construct(private DockerService $docker, private Journal $journal) {}

    /**
     * Removes the temporary containers, those of agents and the steps of image builds that ended longer ago than the
     * waiting time. One that cannot be removed holds up none of the others.
     */
    public function __invoke(): void
    {
        $time = CarbonImmutable::now()->subMinutes(self::WAITING_MINUTES);

        foreach ($this->docker->containers() as $container) {
            rescue(fn () => $this->removeLeft($container, $time));
        }
    }

    /**
     * Removes the container when its work was over at the time.
     */
    private function removeLeft(ContainerSummary $container, CarbonImmutable $time): void
    {
        if ($this->isLeftBehind($container, $time)) {
            $this->remove($container);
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

    /**
     * Whether the work the container was made for is over: it ended before the time, or was made before it and never
     * started. The next start of an agent makes another container. A check of an image takes seconds, so one made
     * before the time is over also while it still runs.
     */
    private function isLeftBehind(ContainerSummary $container, CarbonImmutable $time): bool
    {
        $isCandidate = $container->isOfOneRun() && $container->isMadeBefore($time);
        $isAtWork = $container->isRunning() && ! $container->isProbe();

        if (! $isCandidate || $isAtWork) {
            return false;
        }

        $inspection = $this->docker->inspectNamed($container->name());

        if ($container->isProbe()) {
            return $inspection->isDefined();
        }

        return $inspection
            ->filter(static fn (ContainerInspection $found): bool => $found->state->isOverBefore($time))
            ->isDefined();
    }
}
