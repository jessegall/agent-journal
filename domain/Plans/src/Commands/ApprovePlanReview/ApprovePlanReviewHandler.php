<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApprovePlanReview;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanResolver;

final readonly class ApprovePlanReviewHandler extends PlanCommandHandler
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
     * The approved edition's id, its decider, time and fingerprint being the receipt.
     *
     * @throws PlanReviewRefused
     */
    public function handle(ApprovePlanReviewCommand $command): PlanReviewEdition
    {
        $plan = $this->plan->resolve();

        $edition = $plan->numberedReview($command->editionNumber)
            ->getOrThrow(PlanReviewRefused::notReviewing($plan->number, $plan->status->value));

        $edition->assertRequestedFor($plan);
        $edition->approve($command->actor(), $command->requestKey);
        $plan->settleReview($edition->id, PlanReviewStatus::Approved);

        return $edition;
    }
}
