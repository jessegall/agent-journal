<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\UpdatePlanTask\UpdatePlanTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\PlansApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TasksApi;

#[CommandTest(UpdatePlanTaskCommand::class)]
final class UpdatePlanTaskTest extends EngineTestCase
{
    public function test_a_planned_task_that_ends_counts_as_done_in_its_plan(): void
    {
        $this->actor();

        $tasks = $this->domain(TasksApi::class);
        $plans = $this->domain(PlansApi::class);
        $task = $tasks->create(CreateTaskData::from(['title' => 'Write the parser', 'brief' => 'Parse it.']));
        $plan = $plans->create(CreatePlanData::from(['title' => 'Parser', 'brief' => 'Build the parser.']));
        $phase = $plans->createPhase($plan->id, CreatePhaseData::from(['title' => 'Build', 'goal' => 'It parses.']));

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        $tasks->update($task->id, UpdateTaskData::from(['status' => TaskStatus::Started]));
        $tasks->update($task->id, UpdateTaskData::from(['status' => TaskStatus::Completed]));

        $this->assertDatabaseHas('plan_phase_tasks', ['task_id' => $task->id, 'is_ended' => true]);
    }
}
