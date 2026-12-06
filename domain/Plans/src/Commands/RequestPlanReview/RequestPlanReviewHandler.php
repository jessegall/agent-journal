<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RequestPlanReview;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Resolvers\PlanReviewEditionResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Plan::class, [
    new IdScope(new EntryValue('command.planId')),
])]

// ----------[ Class ]----------

final readonly class RequestPlanReviewHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        #[Resolver]
        private PlanReviewEditionResolver $planReviewEditionResolver,

    ) {}

    /**
     * The new review's id: under the plan's structure lock a planned plan gets its review row, then reads Reviewing.
     *
     * @throws PlanReviewRefused
     */
    public function handle(RequestPlanReviewCommand $command): string
    {
        $plan = $this->plan->resolve();
        $number = $this->planReviewEditionResolver->nextNumberFor($plan)->resolve();
        $review = PlanReviewEdition::create($plan, $command->dispatchedBy(), $number);
        $plan->openReview($review->id, $command->reviewers);

        return $review->id;
    }
}
