<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanTaskPriority;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanTaskPriority::class)]
final class PlanTaskPriorityTest extends EngineTestCase
{
    use SeedsPlans;

    public function test_a_task_in_a_plan_counts_as_normal_and_refuses_a_priority(): void
    {
        [$task] = $this->plannedTask();
        $data = UpdateTaskData::new(priority: TaskPriority::Low->value);

        $this->assertSame(TaskPriority::Normal->value, $this->countedOf($task));
        $this->assertThrows(fn () => $this->dispatch(new UpdateTaskCommand($task->id, $data)), TaskRefused::class);
        $this->assertSame(TaskPriority::Critical->value, Task::query()->findOrFail($task->id)->priority);
    }

    public function test_a_task_that_leaves_its_plan_has_its_own_priority_again(): void
    {
        [$task, $planId] = $this->plannedTask();

        $this->dispatch(new RemovePlanTaskCommand($planId, $task->id));

        $this->assertSame(TaskPriority::Critical->value, $this->countedOf($task));
    }

    public function test_a_task_of_an_ended_plan_has_its_own_priority_again(): void
    {
        [$task, $planId] = $this->plannedTask();

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::Cancelled)));

        $this->assertSame(TaskPriority::Critical->value, $this->countedOf($task));
    }

    /**
     * A critical task in a draft plan, and the id of the plan.
     *
     * @return array{TaskResource, string}
     */
    private function plannedTask(): array
    {
        $plan = $this->plan();
        $task = $this->taskIn($this->phaseOf($plan));
        $data = UpdateTaskData::new(priority: TaskPriority::Critical->value);

        $this->dispatch(new RemovePlanTaskCommand($plan->id, $task->id));
        $this->dispatch(new UpdateTaskCommand($task->id, $data));
        $this->dispatch(new AddPhaseTaskCommand(
            $plan->id,
            Plan::query()->findOrFail($plan->id)->phases()->sole()->id,
            $task->id,
        ));

        return [$task, $plan->id];
    }

    /**
     * The priority of the task that counts now.
     */
    private function countedOf(TaskResource $task): int
    {
        return Task::query()->findOrFail($task->id)->priorityThatCounts();
    }
}
