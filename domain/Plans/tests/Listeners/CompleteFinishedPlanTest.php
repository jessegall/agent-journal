<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Listeners;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\Listeners\CompleteFinishedPlan;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Support\PlanAssertableJournal;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A plan with one phase of two tasks.
 */
#[TestSubject(CompleteFinishedPlan::class)]
final class CompleteFinishedPlanTest extends EngineTestCase
{
    use StartsPlans;

    private string $planId;

    private string $first;

    private string $last;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));

        $this->planId = $plan->id;

        $phaseId = $this->phase('Build');

        [$this->first, $this->last] = [$this->taskIn($phaseId), $this->taskIn($phaseId)];
    }

    public function test_the_last_task_that_is_done_completes_the_plan(): void
    {
        $this->startPlan($this->planId);

        $done = new UpdateTaskCommand($this->first, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));
        $cancelled = new UpdateTaskCommand($this->last, UpdateTaskData::fromTaskStatus(TaskStatus::Cancelled));

        $this->journal
            ->dispatched([$done], function (PlanAssertableJournal $journal): void {
                $journal->assertPlanHasStatus($this->planId, PlanStatus::Started);
            })
            ->dispatched([$cancelled], function (PlanAssertableJournal $journal): void {
                $journal->assertPlanHasStatus($this->planId, PlanStatus::Completed)
                    ->assertRaised(PlanCompleted::class, times: 1);
            });
    }

    public function test_taking_out_the_last_open_task_completes_the_plan(): void
    {
        $this->startPlan($this->planId);
        $this->finish($this->first, TaskStatus::Completed);

        $this->dispatch(new RemovePlanTaskCommand($this->planId, $this->last));

        $this->assertSame(PlanStatus::Completed, $this->planStatus());
    }

    public function test_deleting_the_last_open_task_completes_the_plan(): void
    {
        $this->startPlan($this->planId);
        $this->finish($this->first, TaskStatus::Completed);

        $this->dispatch(new DeleteTaskCommand($this->last));

        $this->assertSame(PlanStatus::Completed, $this->planStatus());
    }

    public function test_a_plan_of_which_every_task_was_cancelled_stays_started(): void
    {
        $this->startPlan($this->planId);

        $this->finish($this->first, TaskStatus::Cancelled);
        $this->finish($this->last, TaskStatus::Cancelled);

        $this->assertSame(PlanStatus::Started, $this->planStatus());
    }

    public function test_a_plan_with_a_phase_without_tasks_stays_started(): void
    {
        $this->phase('Release');
        $this->startPlan($this->planId);

        $this->finish($this->first, TaskStatus::Completed);
        $this->finish($this->last, TaskStatus::Completed);

        $this->assertSame(PlanStatus::Started, $this->planStatus());
    }

    private function phase(string $title): string
    {
        $data = CreatePhaseData::new(title: $title, goal: 'It runs.');

        return $this->dispatch(new CreatePhaseCommand($this->planId, $data))->id;
    }

    private function taskIn(string $phaseId): string
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')));

        $this->dispatch(new AddPhaseTaskCommand($this->planId, $phaseId, $task->id));

        return $task->id;
    }

    private function finish(string $taskId, TaskStatus $status): void
    {
        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus($status)));
    }

    private function planStatus(): PlanStatus
    {
        return Plan::query()->findOrFail($this->planId)->status;
    }
}
