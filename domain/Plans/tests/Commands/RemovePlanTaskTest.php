<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[CommandTest(RemovePlanTaskCommand::class)]
final class RemovePlanTaskTest extends EngineTestCase
{
    public function test_a_task_leaves_the_plan(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
        $this->recordEvents();

        $this->dispatch(new RemovePlanTaskCommand($plan->id, $task->id));

        $this->assertDatabaseCount('plan_phase_tasks', 0);
        $this->assertRaised(PlanTaskRemoved::class);
    }

    public function test_a_deleted_task_leaves_every_plan_that_held_it(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        $this->domain(TasksApi::class)->delete($task->id);

        $this->assertDatabaseCount('plan_phase_tasks', 0);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(CreatePlanData::from([
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ]));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansApi::class)->createPhase($plan->id, CreatePhaseData::from([
            'title' => 'Build',
            'goal' => 'It runs.',
        ]));
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }

    public function test_another_task_stays_in_its_plan(): void
    {
        $this->actor();

        $plans = $this->domain(PlansApi::class);
        $tasks = $this->domain(TasksApi::class);
        $plan = $plans->create(CreatePlanData::from(['title' => 'First', 'brief' => 'One.']));
        $phase = $plans->createPhase($plan->id, CreatePhaseData::from(['title' => 'Build', 'goal' => 'It runs.']));
        $deleted = $tasks->create(CreateTaskData::from(['title' => 'Fix the socket', 'brief' => 'It drops.']));
        $kept = $tasks->create(CreateTaskData::from(['title' => 'Write the parser', 'brief' => 'Parse it.']));

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $deleted->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $kept->id));

        $tasks->delete($deleted->id);

        $this->assertDatabaseCount('plan_phase_tasks', 1);
        $this->assertDatabaseHas('plan_phase_tasks', ['task_id' => $kept->id]);
    }
}
