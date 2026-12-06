<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Resolvers\PlanReviewEditionResolver;

/**
 * The checks every review decision passes, in order: the plan's structure lock first, then the review the decider
 * read still the one asked for (a decided or cancelled review reports its outcome). The plan could not change while
 * it was under review, so the decider read what it decides on.
 */
final readonly class PlanReviewChecks
{
    public function __construct(
        #[Resolver(lock: true)]
        private PlanResolver $planResolver,
        #[Resolver]
        private PlanReviewEditionResolver $planReviewEditionResolver,
    ) {}

    /**
     * @return array{0: Plan, 1: PlanReviewEdition}
     *
     * @throws PlanReviewRefused
     */
    public function certified(string $planId, int $editionNumber): array
    {
        $plan = $this->planResolver->structure($planId)->one()->resolve();
        $edition = $this->planReviewEditionResolver->numberedIn($plan->id, $editionNumber)->optional()->resolve()->getOrElse(null);

        if ($edition === null) {
            throw PlanReviewRefused::notReviewing($plan->number, $plan->status->value);
        }

        if ($edition->status !== PlanReviewStatus::Requested) {
            throw PlanReviewRefused::alreadyDecided($plan->number, $edition->number, $edition->status->value);
        }

        return [
            $plan,
            $edition,
        ];
    }

    /**
     * Marks the plan's current approval historical, once the plan changed under it; a plan with none is left alone.
     */
    public function retireCurrentOf(Plan $plan): void
    {
        $approval = $this->planReviewEditionResolver->currentApprovalOf($plan->id)->optional()->resolve()->getOrElse(null);

        if ($approval === null) {
            return;
        }

        $approval->markHistorical();
    }
}
