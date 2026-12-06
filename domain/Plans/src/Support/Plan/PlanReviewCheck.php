<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use App\Support\Resolver\Attributes\Locked;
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
final readonly class PlanReviewCheck
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PlanResolver $plan,

        #[Resolver]
        private PlanReviewEditionResolver $edition,

    ) {}

    /**
     * @return array{0: Plan, 1: PlanReviewEdition}
     *
     * @throws PlanReviewRefused
     */
    public function certified(string $planId, int $editionNumber): array
    {
        $plan = $this->plan->one($planId)->resolve();
        $edition = $this->edition->numberedIn($plan->id, $editionNumber)->resolveOrThrow(PlanReviewRefused::notReviewing($plan->number, $plan->status->value));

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
        $found = $this->edition->currentApprovalFor($plan->id)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $approval = $found->get();

        $approval->markHistorical();
    }
}
