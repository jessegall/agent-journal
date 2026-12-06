<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlan;

use App\Support\Resolver\Attributes\Locked;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;

final readonly class CancelPlanHandler extends PlanCommandHandler
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PlanResolver $plan,

    ) {}

    /**
     * @throws PlanRevisionChanged
     */
    public function handle(CancelPlanCommand $command): void
    {
        $plan = $this->lockPlanAtRevision($this->plan, $command->planId, $command->expectedRevision);

        if ($command->expectedState !== null && $command->expectedState !== $plan->status) {
            throw PlanRevisionChanged::inState($plan->number, $plan->status->value);
        }

        $plan->cancel($command->reason, $command->dispatchedBy());
    }
}
