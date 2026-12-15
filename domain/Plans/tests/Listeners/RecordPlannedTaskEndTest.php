<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Listeners\RecordPlannedTaskEnd;
use Domain\Plans\PlansApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TasksApi;

#[ListenerTest(RecordPlannedTaskEnd::class)]
final class RecordPlannedTaskEndTest extends EngineTestCase
{
    public function test_a_task_that_ends_counts_as_ended_in_its_plan_and_one_that_goes_on_does_not(): void
    {
        $this->actor();

        $plans = $this->domain(PlansApi::class);
        $tasks = $this->domain(TasksApi::class);
        $plan = $plans->create(CreatePlanData::from(['title' => 'Parser', 'brief' => 'Build the parser.']));
        $phase = $plans->createPhase($plan->id, CreatePhaseData::from(['title' => 'Build', 'goal' => 'It parses.']));
        $ending = $tasks->create(CreateTaskData::from(['title' => 'Write the parser', 'brief' => 'Parse it.']));
        $started = $tasks->create(CreateTaskData::from(['title' => 'Write the lexer', 'brief' => 'Lex it.']));

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $ending->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $started->id));

        $tasks->update($ending->id, UpdateTaskData::from(['status' => TaskStatus::Started]));
        $tasks->update($started->id, UpdateTaskData::from(['status' => TaskStatus::Started]));
        $tasks->update($ending->id, UpdateTaskData::from(['status' => TaskStatus::Completed]));

        $this->assertDatabaseHas('plan_phase_tasks', ['task_id' => $ending->id, 'is_ended' => true]);
        $this->assertDatabaseHas('plan_phase_tasks', ['task_id' => $started->id, 'is_ended' => false]);
    }

    public function test_a_task_in_no_plan_changes_nothing(): void
    {
        $this->actor();

        $tasks = $this->domain(TasksApi::class);
        $task = $tasks->create(CreateTaskData::from(['title' => 'Write the parser', 'brief' => 'Parse it.']));

        $tasks->update($task->id, UpdateTaskData::from(['status' => TaskStatus::Started]));

        $this->assertDatabaseCount('plan_phase_tasks', 0);
    }
}
