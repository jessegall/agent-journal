<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanReview;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanResolver;

final readonly class RequestPlanReviewHandler extends PlanCommandHandler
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
     * Opens a review edition for the locked plan.
     *
     * @throws PlanReviewRefused
     */
    public function handle(RequestPlanReviewCommand $command): PlanReviewEdition
    {
        $plan = $this->plan->resolve();

        $review = $plan->createPlanReviewEdition($command->actor());

        $plan->openReview($review->id, $command->reviewers);

        return $review;
    }
}
