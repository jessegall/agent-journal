<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\SignedInUserReader;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;

/**
 * Takes a plan back to draft before work is added to it, and on to approval once the work stands in it.
 */
final readonly class PlanApprovalSteps
{
    public function __construct(private SignedInUserReader $signedIn, private CommandBus $commands) {}

    /**
     * Sets a plan that waits or is approved back to draft, and gives back where it stood.
     */
    public function reopen(Plan $plan): PlanStatus
    {
        $before = $plan->status;

        if ($before->isOneOf(PlanStatus::AwaitingApproval, PlanStatus::Approved)) {
            $this->moveTo($plan, PlanStatus::Draft);
        }

        return $before;
    }

    /**
     * Has a reopened plan wait again, and approves it when a yes came from the user signed in to this request.
     */
    public function close(Plan $plan, PlanStatus $before, PlanApproval $approval): void
    {
        if ($plan->status->is(PlanStatus::Draft) && ($before->isOneOf(PlanStatus::AwaitingApproval, PlanStatus::Approved) || $this->isAsked($approval))) {
            $this->moveTo($plan, PlanStatus::AwaitingApproval);
        }

        if ($this->isAsked($approval) && $plan->status->is(PlanStatus::AwaitingApproval)) {
            $this->moveTo($plan, PlanStatus::Approved);
        }
    }

    /**
     * Whether it is asked.
     */
    private function isAsked(PlanApproval $approval): bool
    {
        return $approval->is(PlanApproval::OfSignedInUser) && $this->signedIn->actingId()->isDefined();
    }

    /**
     * @param  Plan  $plan
     * @param  PlanStatus  $status
     * @return void
     */
    private function moveTo(Plan $plan, PlanStatus $status): void
    {
        $data = UpdatePlanData::fromPlanStatus($status);

        $this->commands->dispatch(new UpdatePlanCommand($plan->id, $data));

        $plan->refresh();
    }
}
