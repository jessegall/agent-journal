<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\HoldPlan;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanStatusFollowUps;
use Generator;

#[Handles(HoldPlanCommand::class)]
final readonly class HoldPlanHandler extends CommandHandler
{
    public function __construct(private PlanStatusFollowUps $followUps) {}

    /**
     * Holds the plan; a plan that is not approved or started stays as it is.
     */
    public function handle(HoldPlanCommand $command, Plan $plan): Generator
    {
        $previousStatus = $plan->status;

        if (! $previousStatus->isOneOf(PlanStatus::Approved, PlanStatus::Started)) {
            return $plan;
        }

        $plan->holdForApproval();

        yield from $this->followUps->after($plan, $previousStatus, false);

        return $plan;
    }
}
