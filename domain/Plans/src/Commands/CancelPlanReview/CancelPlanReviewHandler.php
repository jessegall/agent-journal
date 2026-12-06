<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlanReview;

use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Resolvers\PlanReviewEditionResolver;

final readonly class CancelPlanReviewHandler extends PlanCommandHandler
{
    /**
     * Records the withdrawal on the edition asked for and takes the plan back to Planned.
     *
     * @throws PlanReviewRefused
     */
    public function handle(CancelPlanReviewCommand $command): void
    {
        $plan = PlanResolver::structure($command->planId)->locked()->one()->resolve();
        $edition = PlanReviewEditionResolver::requestedOf($plan->id)->optional()->resolve()->getOrElse(null);

        if ($plan->status !== PlanStatus::Reviewing || $edition === null) {
            throw PlanReviewRefused::notReviewing($plan->number, $plan->status->value);
        }

        $edition->cancelEdition($command->dispatchedBy());
        $plan->cancelReview($edition->id);
    }
}
