<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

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

        $this->dispatch(new DeleteTaskCommand($task->id));

        $this->assertDatabaseCount('plan_phase_tasks', 0);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }

    public function test_another_task_stays_in_its_plan(): void
    {
        $this->actor();

        $plans = $this->domain(PlansApi::class);
        $tasks = $this->domain(TasksApi::class);
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'First', brief: 'One.')));

        $phase = $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );

        $deleted = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $kept = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Write the parser', brief: 'Parse it.')),
        );

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $deleted->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $kept->id));

        $this->dispatch(new DeleteTaskCommand($deleted->id));

        $this->assertDatabaseCount('plan_phase_tasks', 1);
        $this->assertDatabaseHas('plan_phase_tasks', ['task_id' => $kept->id]);
    }
}
