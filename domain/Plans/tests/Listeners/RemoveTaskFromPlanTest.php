<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Listeners\RemoveTaskFromPlan;
use Domain\Plans\PlansApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;

#[ListenerTest(RemoveTaskFromPlan::class)]
final class RemoveTaskFromPlanTest extends EngineTestCase
{
    public function test_a_deleted_task_leaves_every_plan_that_held_it(): void
    {
        $this->actor();

        $plans = $this->domain(PlansApi::class);
        $tasks = $this->domain(TasksApi::class);
        $first = $plans->create(CreatePlanData::from(['title' => 'First', 'brief' => 'One.']));
        $second = $plans->create(CreatePlanData::from(['title' => 'Second', 'brief' => 'Two.']));
        $task = $tasks->create(CreateTaskData::from(['title' => 'Fix the socket', 'brief' => 'It drops.']));

        foreach ([
            $first,
            $second,
        ] as $plan) {
            $phase = $plans->createPhase($plan->id, CreatePhaseData::from(['title' => 'Build', 'goal' => 'It runs.']));

            $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
        }

        $this->assertDatabaseCount('plan_phase_tasks', 2);

        $tasks->delete($task->id);

        $this->assertDatabaseCount('plan_phase_tasks', 0);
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
