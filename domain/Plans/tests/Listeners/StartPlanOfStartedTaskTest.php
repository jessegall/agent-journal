<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Listeners;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Listeners\StartPlanOfStartedTask;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartPlanOfStartedTask::class)]
final class StartPlanOfStartedTaskTest extends EngineTestCase
{
    use StartsPlans;

    public function test_an_approved_plan_starts_with_its_first_task_and_another_plan_waits(): void
    {
        $this->actor();

        [$planId, $taskId] = $this->planWithTask('Ship it');
        [$otherId] = $this->planWithTask('Tidy up');

        foreach ([$planId, $otherId] as $id) {
            $this->approvePlan($id);
        }

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $this->assertSame(PlanStatus::Started, Plan::query()->findOrFail($planId)->status);
        $this->assertSame(PlanStatus::Approved, Plan::query()->findOrFail($otherId)->status);
    }

    /**
     * The id of a new plan with one task, and of that task.
     *
     * @return array{string, string}
     */
    private function planWithTask(string $title): array
    {
        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: $title, brief: 'Release 6.')))->id;
        $phase = CreatePhaseData::new(title: 'Build', goal: 'It runs.');
        $phaseId = $this->dispatch(new CreatePhaseCommand($planId, $phase))->id;
        $taskId = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')))->id;

        $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $taskId));

        return [$planId, $taskId];
    }
}
