<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerSummary;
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

    public function __construct(private DockerService $docker) {}

    /**
     * Removes the temporary containers that ended longer ago than the waiting time.
     */
    public function __invoke(): void
    {
        $time = CarbonImmutable::now()->subMinutes(self::WAITING_MINUTES);

        foreach ($this->docker->containers() as $container) {
            if ($this->isLeftBehind($container, $time)) {
                $this->docker->removeContainer($container->id);
            }
        }
    }

    /**
     * Whether the container was made for one piece of work that is over: it ended before the time, or was made before it and
     * never started. A check of an image takes seconds, so one made before the time is over also while it still runs.
     */
    private function isLeftBehind(ContainerSummary $container, CarbonImmutable $time): bool
    {
        $isCandidate = $container->isTemporary() && $container->isMadeBefore($time);

        if (! $isCandidate) {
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
