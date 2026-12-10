<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlanReview;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

final readonly class CancelPlanReviewHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private PlanResolver $plan,

    ) {}

    /**
     * Records the withdrawal on the edition asked for and takes the plan back to Planned.
     *
     * @throws PlanReviewRefused
     */
    public function handle(CancelPlanReviewCommand $command): void
    {
        $plan = $this->plan->resolve();

        $plan->assertReviewing();

        $edition = $plan->requestedReview()->option()
            ->getOrThrow(PlanReviewRefused::notReviewing($plan->number, $plan->status->value));

        $edition->cancelEdition($command->actor());
        $plan->cancelReview($edition->id);
    }
}
