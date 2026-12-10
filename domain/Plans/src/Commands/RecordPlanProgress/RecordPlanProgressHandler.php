<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPlanProgress;

use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

/**
 * Keeps the counts on the plan.
 *
 * @deprecated
 */
final readonly class RecordPlanProgressHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private PlanResolver $plan,

    ) {}

    public function handle(RecordPlanProgressCommand $command): void
    {
        $plan = $this->plan->byId($command->planId)->resolve();

        $plan->recordProgress($command->progress);
    }
}
