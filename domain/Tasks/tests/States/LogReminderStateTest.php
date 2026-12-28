<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\LogReminderState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LogReminderState::class)]
final class LogReminderStateTest extends EngineTestCase
{
    use CallsHooksWithTasks;

    /**
     * The payload of a call the driver makes for a native agent of the agent.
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

    public function test_an_agent_that_is_held_may_edit_again_once_its_task_went_to_another(): void
    {
        $agent = $this->agentWithStartedTask();

        for ($edit = 0; $edit < 30; $edit++) {
            $this->linesAfter($agent, ToolType::Write);
        }

        $this->assertSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Write)->decision);

        $task = Task::query()->heldBy($agent->actorId())->sole();
        $data = AssignTaskData::new(holder: $this->agentActor()->actorId());

        $this->dispatch(new AssignTaskCommand($task->id, $data));

        // Its next task starts with a count of its own.
        $next = $this->taskOf($agent, 'Fix the plug');

        $this->dispatch(new UpdateTaskCommand($next->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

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

    public function test_an_agent_that_never_started_the_task_an_agent_above_gave_it_is_asked_for_a_log_line_too(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();
        $this->dispatch(new UpdateSettingCommand(TasksRootState::EDITS_BEFORE_LOG, 3));

        [$parent, $child] = $this->assignedFamily();

        $this->taskOf($parent, 'Write the docs');
        $task = $this->taskFrom($parent, $child, 'Fix the socket');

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

    public function test_of_several_started_tasks_it_names_the_one_started_last(): void
    {
        $agent = $this->agentWithStartedTask();

        $this->dispatch(new UpdateSettingCommand(TasksRootState::EDITS_BEFORE_LOG, 1));

        $second = $this->taskOf($agent, 'Paint the fence');

        $this->dispatch(new UpdateTaskCommand($second->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $line = $this->linesAfter($agent, ToolType::Write);

        $this->assertStringContainsString('Paint the fence', $line);
        $this->assertStringNotContainsString('Fix the socket', $line);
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
