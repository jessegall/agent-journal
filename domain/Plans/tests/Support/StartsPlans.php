<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Tests\Support\EngineTestCase;

/**
 * Takes a plan through its steps, as an agent and a user do.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait StartsPlans
{
    /**
     * Has the current user approve the plan.
     */
    protected function approvePlan(string $planId): void
    {
        foreach ([PlanStatus::AwaitingApproval, PlanStatus::Approved] as $status) {
            $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus($status)));
        }
    }

    /**
     * Has the current user approve the plan, and starts it.
     */
    protected function startPlan(string $planId): void
    {
        $this->approvePlan($planId);

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::Started)));
    }
}
