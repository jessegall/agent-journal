<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plans\Commands\ApplyApproval\ApplyApprovalCommand;
use Domain\Plans\Commands\HoldPlan\HoldPlanCommand;
use Domain\Plans\Dto\ApprovedAhead;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Models\Plan;

/**
 * Keeps a plan approved by a yes given ahead as long as that yes stands, and holds it once it does not.
 */
final readonly class AheadPlanSteps
{
    public function __construct(private AheadApprovals $approvals, private CommandBus $commands) {}

    /**
     * The yes that may approve the plan again after work is added: the one that approves it now. A plan whose yes no
     * longer stands is held first.
     *
     * @param  Option<ApprovedAhead>  $ahead
     * @param  Plan  $plan
     * @return Option<ApprovedAhead>
     */
    public function open(Option $ahead, Plan $plan): Option
    {
        foreach ($ahead as $yes) {
            $this->approvals->assertOf($yes, $plan);

            if ($plan->approval_id->getOrElse('') !== $yes->approvalId) {
                return new None();
            }

            if ($this->approvals->standing($yes->approvalId, $plan)->isDefined()) {
                return new Some($yes);
            }

            $this->hold($plan);
        }

        return new None();
    }

    /**
     * Approves a plan that was approved before the work was added.
     *
     * @param  Option<ApprovedAhead>  $kept
     * @param  Plan  $plan
     * @param  PlanStatus  $before
     */
    public function close(Option $kept, Plan $plan, PlanStatus $before): void
    {
        if ($before->isNot(PlanStatus::Approved)) {
            return;
        }

        foreach ($kept as $yes) {
            $this->commands->dispatch(new ApplyApprovalCommand($plan->id, $yes->approvalId));

            $plan->refresh();
        }
    }

    /**
     * Holds the plan that the yes approves now, if it approves one.
     */
    public function holdPlanOf(AheadApproval $approval): void
    {
        foreach ($approval->plan_id as $planId) {
            foreach (Option::fromValue(Plan::query()->find($planId)) as $plan) {
                if ($plan->approval_id->getOrElse('') === $approval->id) {
                    $this->hold($plan);
                }
            }
        }
    }

    /**
     * Puts the plan back to wait for a user.
     */
    private function hold(Plan $plan): void
    {
        $this->commands->dispatch(new HoldPlanCommand($plan->id));

        $plan->refresh();
    }
}
