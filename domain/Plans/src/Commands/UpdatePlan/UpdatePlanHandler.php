<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UpdatePlan;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanStatusFollowUps;
use Generator;

#[Handles(UpdatePlanCommand::class)]
final readonly class UpdatePlanHandler extends CommandHandler
{
    public function __construct(
        private CurrentActor $current,
        private UserActorType $users,
        private PlanStatusFollowUps $followUps,
    ) {}

    /**
     * Updates the plan, which only a user approves, and docks or closes its card by how its status changed. The tasks of
     * a plan that ends without approval wait.
     */
    public function handle(UpdatePlanCommand $command, Plan $plan, UpdatePlanData $data): Generator
    {
        $previousStatus = $plan->status;

        $isApproval = $data->status === PlanStatus::Approved;

        if ($isApproval) {
            if (! $this->users->includes($this->current->actor())) {
                throw PlanRefused::onlyUsersApprove($plan->number);
            }

            if ($plan->status->isNot(PlanStatus::Approved)) {
                $approver = $this->current->actor();

                $plan->keepApprover($approver);
            }
        }

        $plan->updateWith($data);

        yield from $this->followUps->after($plan, $previousStatus, $isApproval);

        return $plan;
    }
}
