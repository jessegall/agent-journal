<?php

declare(strict_types=1);

namespace Domain\Plans\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\Dto\OverviewText;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanOverviewReader;
use Domain\Plans\Support\WorkedPlanReader;
use Override;

/**
 * The plan an agent works on in its overview, whole.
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
        return 800;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return $this->plans->planOf($actor)
            ->map(fn (Plan $plan): array => [OverviewText::ofRecord($this->overviews->overviewOf($plan->id))])
            ->getOrElse([]);
    }
}
