<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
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
    private const array OF_SUBAGENT = ['agent_id' => 'a63b'];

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

    public function test_a_native_subagent_is_asked_for_a_log_line_and_held_until_it_writes_one(): void
    {
        $agent = $this->agentWithStartedTask();

        for ($edit = 1; $edit < 20; $edit++) {
            $this->assertSame('', $this->subagentLinesAfter($agent));
        }

        $reminder = $this->subagentLinesAfter($agent);

        $this->assertSame(__('tasks.prompts.subagent_log_now', ['count' => 20]), $reminder);

        for ($edit = 0; $edit < 10; $edit++) {
            $this->subagentLinesAfter($agent);
        }

        $this->assertSame(HookDecision::Deny, $this->subagentEditRequest($agent)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Write)->decision);

        $logTool = new Some('mcp__journal__task_logs_create');
        $log = new HookCall('PostToolUse', self::OF_SUBAGENT, ToolType::Journal, toolName: $logTool);
        $this->dispatch(new ListenHookCommand($agent->actorId(), $log));

        $this->assertNotSame(HookDecision::Deny, $this->subagentEditRequest($agent)->decision);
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

    /**
     * What the native subagent of the agent is told after an edit.
     */
    private function subagentLinesAfter(Actor $agent): string
    {
        return $this->callHook($agent, 'PostToolUse', ToolType::Write, self::OF_SUBAGENT)->context->getOrElse('');
    }

    /**
     * The native subagent of the agent asks to edit.
     */
    private function subagentEditRequest(Actor $agent): HookResponse
    {
        return $this->callHook($agent, 'PreToolUse', ToolType::Write, self::OF_SUBAGENT);
    }
}
