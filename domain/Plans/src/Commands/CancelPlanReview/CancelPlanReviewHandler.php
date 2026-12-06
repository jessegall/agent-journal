<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlanReview;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Resolvers\PlanReviewEditionResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Plan::class, [
    new IdScope(new EntryValue('command.planId')),
])]

// ----------[ Class ]----------

final readonly class CancelPlanReviewHandler extends PlanCommandHandler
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
     * Records the withdrawal on the edition asked for and takes the plan back to Planned.
     *
     * @throws PlanReviewRefused
     */
    public function handle(CancelPlanReviewCommand $command): void
    {
        $plan = $this->plan->resolve();
        $requested = $this->planReviewEditionResolver->requestedFor($plan->id)->optional()->resolve();
        $notReviewing = PlanReviewRefused::notReviewing($plan->number, $plan->status->value);

        if ($plan->status !== PlanStatus::Reviewing) {
            throw $notReviewing;
        }

        $edition = $requested->getOrThrow($notReviewing);

        $edition->cancelEdition($command->dispatchedBy());
        $plan->cancelReview($edition->id);
    }
}
