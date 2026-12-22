<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\States\TasksRootState;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(TasksRootState::class)]
final class TasksRootStateTest extends EngineTestCase
{
    /**
     * The payload of a call the driver makes for a native subagent of the agent.
     */
    private const array OF_SUBAGENT = ['agent_id' => 'a63b'];

    use SeedsAssignments;

    public function test_a_stop_with_a_task_started_is_refused_once_and_then_passes(): void
    {
        $agent = $this->agentWithStartedTask();

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
        $passed = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
    }

    public function test_a_stop_after_another_states_refusal_is_still_refused_for_a_started_task(): void
    {
        $agent = $this->agentWithStartedTask();

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
    }

    public function test_a_stop_with_no_task_started_passes(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->assertNotSame(HookDecision::Deny, $response->decision);
    }

    public function test_a_stop_with_an_open_task_of_its_own_is_refused_until_it_stops_twice_without_work(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Write the guide', TaskPriority::High);

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
        $passed = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->callHook($agent, 'PostToolUse', ToolType::Read);

        $refusedAgain = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString((string) $task->number, $refused->reason->getOrElse(''));
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertSame(HookDecision::Deny, $refusedAgain->decision);
    }

    public function test_an_agent_that_finished_a_task_is_handed_the_open_one_with_the_highest_priority(): void
    {
        $agent = $this->agentWithStartedTask();
        $normal = $this->taskOf($agent, 'Write the docs');
        $high = $this->taskOf($agent, 'Fix the login', TaskPriority::High);

        $this->finishStartedTaskOf($agent);

        $lines = $this->linesAfter($agent, ToolType::Journal);

        $this->assertStringContainsString('Fix the login', $lines);
        $this->assertStringContainsString('task_overview', $lines);
        $this->assertStringNotContainsString('Do it well.', $lines);
        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($high->id)->status);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($normal->id)->status);
        $this->assertSame('', $this->linesAfter($agent, ToolType::Journal));
    }

    public function test_an_agent_with_another_task_started_or_that_chooses_itself_is_handed_none(): void
    {
        $agent = $this->agentWithStartedTask();
        $other = $this->taskOf($agent, 'Write the docs');

        $this->dispatch(new UpdateTaskCommand($other->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $open = $this->taskOf($agent, 'Fix the login');

        $this->finishStartedTaskOf($agent);
        $this->linesAfter($agent, ToolType::Journal);

        $this->dispatch(new UpdateSettingCommand(TasksRootState::AGENTS_CHOOSE, true));

        $this->finishStartedTaskOf($agent);
        $this->linesAfter($agent, ToolType::Journal);

        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($open->id)->status);
    }

    public function test_a_task_that_changed_hands_is_not_started_by_itself(): void
    {
        $agent = $this->agentWithStartedTask();
        $open = $this->taskOf($agent, 'Write the docs');

        $this->finishStartedTaskOf($agent);

        Task::query()->whereKey($open->id)->update(['holder_actor_id' => null]);

        $this->assertSame('', $this->linesAfter($agent, ToolType::Journal));
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($open->id)->status);
    }

    public function test_a_change_of_a_finished_task_starts_no_other(): void
    {
        $agent = $this->agentWithStartedTask();
        $finished = Task::query()->heldBy($agent->actorId())->sole();

        $this->finishStartedTaskOf($agent);
        $this->linesAfter($agent, ToolType::Journal);

        $open = $this->taskOf($agent, 'Write the docs');

        $this->dispatch(new UpdateTaskCommand($finished->id, UpdateTaskData::new(outcome: 'Fixed.')));

        $this->assertSame('', $this->linesAfter($agent, ToolType::Journal));
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($open->id)->status);
    }

    public function test_a_parent_that_finishes_a_task_of_its_subagent_is_handed_none_itself(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $own = $this->taskOf($parent, 'Write the docs');
        $task = $this->taskOf($child, 'Fix the socket');
        $finish = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));

        $this->asActor($parent, fn () => $this->dispatch($finish));

        $this->assertSame('', $this->linesAfter($parent, ToolType::Journal));
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($own->id)->status);
    }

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

    #[TestWith([TaskStatus::Started, 5, 'started tasks'])]
    #[TestWith([TaskStatus::Testing, 10, 'tasks in testing'])]
    public function test_an_agent_with_many_tasks_in_a_status_is_reminded_once_and_never_held(
        TaskStatus $status,
        int $many,
        string $words,
    ): void {
        $this->actor();

        $agent = $this->agentActor();
        $change = UpdateTaskData::new(status: $status);

        for ($number = 1; $number <= $many; $number++) {
            $this->assertStringNotContainsString($words, $this->linesAfter($agent, ToolType::Shell));

            $task = $this->taskOf($agent, "Task {$number}");

            $this->asActor($agent, fn () => $this->dispatch(new UpdateTaskCommand($task->id, $change)));
        }

        $this->assertStringContainsString("{$many} {$words}", $this->linesAfter($agent, ToolType::Shell));
        $this->assertStringNotContainsString($words, $this->linesAfter($agent, ToolType::Shell));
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

        $asked = $this->subagentLinesAfter($agent);

        $this->assertSame(__('tasks.prompts.subagent_log_now', ['count' => 20]), $asked);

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

        [$parent, $child] = $this->assignedFamily();

        $this->taskOf($parent, 'Write the docs');
        $task = $this->taskOf($child, 'Fix the socket');

        for ($edit = 1; $edit < 20; $edit++) {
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

    /**
     * An agent that created a task and started it.
     */
    private function agentWithStartedTask(): Actor
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Fix the socket');

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        return $agent;
    }

    /**
     * An open task of the agent.
     */
    private function taskOf(Actor $agent, string $title, TaskPriority $priority = TaskPriority::Normal): TaskResource
    {
        $data = CreateTaskData::new(title: $title, brief: 'Do it well.', priority: $priority->value);

        return $this->asActor($agent, fn () => $this->dispatch(new CreateTaskCommand($data)));
    }

    /**
     * Completes the first task the agent has started.
     */
    private function finishStartedTaskOf(Actor $agent): void
    {
        $started = Task::query()->heldBy($agent->actorId())->startedLowestNumberFirst()->firstOrFail();

        $this->dispatch(new UpdateTaskCommand($started->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
    }

    /**
     * What the agent reads after it used a tool of the type; nothing for no lines.
     */
    private function linesAfter(Actor $agent, ToolType $type): string
    {
        return $this->callHook($agent, 'PostToolUse', $type)->context->getOrElse('');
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

    /**
     * The agent asks to use a tool of the type.
     */
    private function requestTool(Actor $agent, ToolType $type): HookResponse
    {
        return $this->callHook($agent, 'PreToolUse', $type);
    }

    /**
     * Sends the hook of a tool of the type.
     *
     * @param  array<string, string>  $payload
     */
    private function callHook(Actor $agent, string $event, ToolType $type, array $payload = []): HookResponse
    {
        $call = new HookCall($event, $payload, $type, shellCall: None::create(), toolSummary: None::create());

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }

    /**
     * A stop hook call, sent again right after a refused stop when the flag says so.
     */
    private function stopCall(bool $isAfterRefusal): HookCall
    {
        return new HookCall(
            'Stop',
            ['stop_hook_active' => $isAfterRefusal],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );
    }
}
