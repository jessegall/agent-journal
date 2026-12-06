<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\EditPlan;

use App\Support\Resolver\Attributes\Locked;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\Plan\PlanReviewCheck;

final readonly class EditPlanHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private PlanReviewCheck $approvals,

    ) {}

    /**
     * Gives the plan its new text as a new revision; an approval of the earlier content stays recorded but becomes
     * historical.
     *
     * @throws PlanRevisionChanged
     */
    public function handle(EditPlanCommand $command): int
    {
        $plan = $this->lockPlanAtRevision($this->plan, $command->planId, $command->expectedRevision);

        $plan->describe(
            $command->title ?? $plan->title,
            $command->brief ?? $plan->brief,
            $command->type ?? $plan->type,
        );

        $this->approvals->retireCurrentOf($plan);

        return $plan->revision;
    }
}
