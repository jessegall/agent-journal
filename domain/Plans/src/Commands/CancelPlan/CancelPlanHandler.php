<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlan;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Resolvers\PlanResolver;

final readonly class CancelPlanHandler extends PlanCommandHandler
{
    public function __construct(
        #[Resolver(lock: true)]
        private PlanResolver $planResolver,
    ) {}

    /**
     * @throws PlanRevisionChanged
     */
    public function handle(CancelPlanCommand $command): void
    {
        $plan = $this->lockPlanAtRevision($this->planResolver, $command->planId, $command->expectedRevision);

        if ($command->expectedState !== null && $command->expectedState !== $plan->status) {
            throw PlanRevisionChanged::inState($plan->number, $plan->status->value);
        }

        $plan->cancel($command->reason, $command->dispatchedBy());
    }
}
