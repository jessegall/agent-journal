<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;

/**
 * What other domains find of the plans.
 */
final readonly class PlansApi implements Contracts\PlansApi
{
    /**
     * @use AccessesResources<Plan, PlanResource, PlanFilters>
     */
    use AccessesResources;

    /**
     * Every plan.
     *
     * @return ModelQuery<Plan>
     */
    private function records(): ModelQuery
    {
        return Plan::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): PlanFilters
    {
        return PlanFilters::all();
    }
}
