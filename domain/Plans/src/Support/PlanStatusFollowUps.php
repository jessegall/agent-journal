<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Jobs\NotifyPlanStatus;
use Domain\Plans\Jobs\UpdatePlanDock;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStatus;
use Generator;

/**
 * What follows a change of a plan's status.
 */
final readonly class PlanStatusFollowUps
{
    public function __construct(private TasksApi $tasks, private PlanTaskStartChooser $starter) {}

    /**
     * Starts, docks, hands out and tells of the plan as its new status asks for.
     *
     * @param  Plan  $plan
     * @param  PlanStatus  $previousStatus
     * @param  bool  $isApproval
     * @return Generator<int, UpdatePlanDock|NotifyPlanStatus>
     */
    public function after(Plan $plan, PlanStatus $previousStatus, bool $isApproval): Generator
    {
        // A plan whose work began before it had to be approved goes on at once.
        if (
            $plan->status->is(PlanStatus::Approved)
            && $plan->firstTaskIn(TaskStatus::Started, TaskStatus::Testing, TaskStatus::Completed)->isDefined()
        ) {
            $plan->updateWith(UpdatePlanData::fromPlanStatus(PlanStatus::Started));
        }

        // The last task of a plan that was held may have been done meanwhile.
        if (
            $plan->status->is(PlanStatus::Started)
            && $previousStatus->is(PlanStatus::AwaitingApproval)
            && $plan->isDone()
        ) {
            $plan->updateWith(UpdatePlanData::fromPlanStatus(PlanStatus::Completed));
        }

        if ($plan->status->isEnded()) {
            $this->starter->leaveToChoice($previousStatus, $plan->taskIds());
        }

        yield new UpdatePlanDock($plan->id, $previousStatus, $plan->status);

        if ($isApproval) {
            $this->tasks->handOut();
        }

        if (
            $plan->status->isNot($previousStatus)
            && $plan->status->isOneOf(PlanStatus::Approved, PlanStatus::Started)
        ) {
            $resource = $plan->asResource();

            yield new NotifyPlanStatus($resource);
        }
    }
}
