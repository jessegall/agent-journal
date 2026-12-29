<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Plans\Dto\PlanStanding;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanProgressReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives each of the plans with how far it is, by its id, read in the same few queries however many there are.
 *
 * @implements ResultFormat<Collection<string, PlanStanding>>
 */
final readonly class PlanStandings implements ResultFormat
{
    public function __construct(private PlanProgressReader $progress) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, Plan> $plans
         */
        $plans = $filters->recordsOf($query);

        $this->progress->count($plans->values()->all());

        return $plans->map(static fn (Plan $plan): PlanStanding => new PlanStanding(
            $plan->asResource(),
            $plan->taskProgress(),
        ));
    }
}
