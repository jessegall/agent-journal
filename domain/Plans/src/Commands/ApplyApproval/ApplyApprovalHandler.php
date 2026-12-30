<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApplyApproval;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\AheadApprovals;
use Domain\Plans\Support\PlanStatusFollowUps;
use Generator;

#[Handles(ApplyApprovalCommand::class)]
final readonly class ApplyApprovalHandler extends CommandHandler
{
    public function __construct(
        private AheadApprovals $approvals,
        private ActorResolver $actors,
        private PlanStatusFollowUps $followUps,
    ) {}

    /**
     * Approves the plan with the user who said yes as approver; a plan whose yes no longer stands keeps waiting.
     */
    public function handle(ApplyApprovalCommand $command, Plan $plan): Generator
    {
        if ($plan->status->isNot(PlanStatus::AwaitingApproval)) {
            return $plan;
        }

        foreach ($this->approvals->standing($command->approvalId, $plan) as $approval) {
            $previousStatus = $plan->status;

            foreach ($approval->ownerActorId() as $userActorId) {
                $plan->keepAheadApprover($this->actors->actorOf($userActorId), $approval->id);
            }

            $plan->updateWith(UpdatePlanData::fromPlanStatus(PlanStatus::Approved));

            yield from $this->followUps->after($plan, $previousStatus, true);
        }

        return $plan;
    }
}
