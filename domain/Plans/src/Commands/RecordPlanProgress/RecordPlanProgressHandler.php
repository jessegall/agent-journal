<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RecordPlanProgress;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

/**
 * Keeps the counts on the plan.
 */
final readonly class RecordPlanProgressHandler implements CommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private PlanResolver $plan,

    ) {}

    public function handle(RecordPlanProgressCommand $command): void
    {
        $plan = $this->plan->resolve();

        $plan->recordProgress($command->progress);
    }
}
