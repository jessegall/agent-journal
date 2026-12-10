<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CancelPlan;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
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

        #[Bind, Lock]
        private PlanResolver $plan,

    ) {}

    /**
     * @throws PlanRevisionChanged
     */
    public function handle(CancelPlanCommand $command): void
    {
        $plan = $this->plan->resolve();

        $plan->assertEditableAtRevision($command->expectedRevision);

        $expectedState = $command->expectedState;

        if ($expectedState !== null) {
            $plan->assertAtState($expectedState);
        }

        $plan->cancel($command->reason, $command->actor());
    }
}
