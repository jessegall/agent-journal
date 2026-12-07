<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\SettlePlanReview;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

/**
 * Makes the one change of the plan its command names.
 */
final readonly class SettlePlanReviewHandler implements CommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private PlanResolver $plan,

    ) {}

    public function handle(SettlePlanReviewCommand $command): void
    {
        $plan = $this->plan->resolve();

        $plan->settleReview($command->editionId, $command->decision);
    }
}
