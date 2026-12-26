<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\LogReminderState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(LogReminderState::class)]
final class LogReminderStateTest extends EngineTestCase
{
    use CallsHooksWithTasks;

    /**
     * The payload of a call the driver makes for a native subagent of the agent.
     */
    public function test_an_agent_is_asked_for_a_log_line_after_enough_edits_and_held_when_it_writes_none(): void
    {
        $agent = $this->agentWithStartedTask();

        for ($edit = 1; $edit < 20; $edit++) {
            $this->assertSame('', $this->linesAfter($agent, ToolType::Write));
        }

        $this->assertStringContainsString('Fix the socket', $this->linesAfter($agent, ToolType::Write));

        for ($edit = 0; $edit < 10; $edit++) {
            $this->assertNotSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Write)->decision);

            $this->linesAfter($agent, ToolType::Write);
        }

        $this->assertSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Write)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Shell)->decision);

        $task = Task::query()->heldBy($agent->actorId())->sole();

        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: 'Halfway.')));

        $this->assertNotSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Write)->decision);
    }

    public function test_edits_without_a_task_started_ask_for_nothing(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        for ($edit = 0; $edit < 31; $edit++) {
            $this->assertSame('', $this->linesAfter($agent, ToolType::Write));
        }

        $this->assertNotSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Write)->decision);
    }

    public function test_a_subagent_that_never_started_its_task_is_asked_for_a_log_line_too(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(TasksRootState::EDITS_BEFORE_LOG, 3));

        [$parent, $child] = $this->assignedFamily();

        $this->taskOf($parent, 'Write the docs');
        $task = $this->taskOf($child, 'Fix the socket');

        for ($edit = 1; $edit < 3; $edit++) {
            $this->assertSame('', $this->linesAfter($child, ToolType::Write));
            $this->linesAfter($parent, ToolType::Write);
        }

        $this->assertStringContainsString('Fix the socket', $this->linesAfter($child, ToolType::Write));
        $this->assertSame('', $this->linesAfter($parent, ToolType::Write));

        for ($edit = 0; $edit < 10; $edit++) {
            $this->linesAfter($child, ToolType::Write);
        }

        $this->assertSame(HookDecision::Deny, $this->requestTool($child, ToolType::Write)->decision);

        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: 'Halfway.')));

        $this->assertNotSame(HookDecision::Deny, $this->requestTool($child, ToolType::Write)->decision);
    }

    public function test_it_comes_with_the_first_edit_and_leaves_with_a_log_line(): void
    {
        $agent = $this->agentWithStartedTask();
        $task = Task::query()->heldBy($agent->actorId())->sole();

        $this->linesAfter($agent, ToolType::Write);

        $this->assertTrue($this->isOnStackOf($agent, LogReminderState::class));

        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new(text: 'Halfway.')));

        $this->assertFalse($this->isOnStackOf($agent, LogReminderState::class));
    }
}
