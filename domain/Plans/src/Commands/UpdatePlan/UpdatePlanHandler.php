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
use Domain\Plans\Jobs\NotifyPlanStatus;
use Domain\Plans\Jobs\UpdatePlanDock;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanTaskStartChooser;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Contracts\TasksApi;
use Generator;

#[Handles(UpdatePlanCommand::class)]
final readonly class UpdatePlanHandler extends CommandHandler
{
    public function __construct(
        private TasksApi $tasks,
        private CurrentActor $current,
        private UserActorType $users,
        private PlanTaskStartChooser $starter,
    ) {}

    /**
     * Updates the plan, which only a user approves, and docks or closes its card by how its status changed. The tasks of
     * a plan that ends without approval wait.
     */
    public function handle(UpdatePlanCommand $command, Plan $plan, UpdatePlanData $data): Generator
    {
        $previousStatus = $plan->status;

        if ($data->status === PlanStatus::Approved && ! $this->users->includes($this->current->actor())) {
            throw PlanRefused::onlyUsersApprove($plan->number);
        }

        if ($data->status === PlanStatus::Approved && $plan->status->isNot(PlanStatus::Approved)) {
            $approver = $this->current->actor();

            $plan->keepApprover($approver);
        }

        $plan->updateWith($data);

        // A plan whose work began before it had to be approved goes on at once.
        if (
            $plan->status->is(PlanStatus::Approved)
            && $plan->firstTaskIn(TaskStatus::Started, TaskStatus::Testing)->isDefined()
        ) {
            $plan->updateWith(UpdatePlanData::fromPlanStatus(PlanStatus::Started));
        }

        if ($plan->status->isEnded()) {
            $this->starter->leaveToChoice($previousStatus, $plan->taskIds());
        }

        yield new UpdatePlanDock($command->planId, $previousStatus, $plan->status);

        if ($data->status === PlanStatus::Approved) {
            $this->tasks->handOut();
        }

        if (
            $plan->status->isNot($previousStatus)
            && $plan->status->isOneOf(PlanStatus::Approved, PlanStatus::Started)
        ) {
            yield new NotifyPlanStatus($command->planId, $plan->status);
        }

        return $plan;
    }
}
