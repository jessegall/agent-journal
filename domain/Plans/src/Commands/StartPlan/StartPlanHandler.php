<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\StartPlan;

use App\Bus\Attributes\AtomicChildren;
use Domain\Plans\Commands\ActivatePlanWork\ActivatePlanWorkCommand;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Generator;

/**
 * Starts the plan once, under its row lock, by the same rule the plans read offers; a start that changed the plan
 * puts its working frame on the starting agent's stack in the same transaction.
 */
#[AtomicChildren('The work frame belongs to the plan start.')]
final readonly class StartPlanHandler extends PlanCommandHandler
{
    /**
     * @return Generator<int, ActivatePlanWorkCommand, null, null>
     */
    public function handle(StartPlanCommand $command): Generator
    {
        $plan = Plan::query()->whereKey($command->planId)->lockForUpdate()->firstOr(
            PlanMissing::throwing()->withId($command->planId),
        );

        if ($plan->startOnce($command->dispatchedBy())) {
            yield new ActivatePlanWorkCommand($plan->id);
        }

        return null;
    }
}
