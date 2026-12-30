<?php

declare(strict_types=1);

namespace Domain\Plans\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\RecordLines;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanOverviewReader;
use Domain\Plans\Support\WorkedPlanReader;
use Override;

/**
 * The plan an agent works on in its overview, whole but for its ended tasks, which are counted.
 */
final readonly class WorkedPlanSection implements OverviewSection
{
    public function __construct(private WorkedPlanReader $plans, private PlanOverviewReader $overviews) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('plans.overview.worked_on');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 1080;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return $this->plans->planOf($actor)
            ->map(fn (Plan $plan): array => RecordLines::of($this->overviews->workingOverviewOf($plan->id)))
            ->getOrElse([]);
    }
}
