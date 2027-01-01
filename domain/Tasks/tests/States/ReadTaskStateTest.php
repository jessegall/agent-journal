<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\States\ReadTaskState;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadTaskState::class)]
final class ReadTaskStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_writing_is_held_after_five_uses_until_the_given_task_is_read(): void
    {
        $agent = $this->agentActor();
        $next = $this->nextTaskOf($agent);

        $uses = array_map(fn (int $use): HookDecision => $this->requestWrite($agent)->decision, range(1, 5));

        $this->assertNotContains(HookDecision::Deny, $uses);
        $this->assertSame(HookDecision::Deny, $this->requestWrite($agent)->decision);

        $this->asActor($agent, static fn () => JournalServer::tool(TaskOverviewTool::class, ['task' => $next->id]));

        $this->assertNotSame(HookDecision::Deny, $this->requestWrite($agent)->decision);
    }

    public function test_the_agent_is_reminded_of_the_task_when_two_uses_are_left(): void
    {
        $agent = $this->agentActor();
        $next = $this->nextTaskOf($agent);
        $lines = [];

        foreach (range(1, 3) as $use) {
            $this->requestWrite($agent);

            $lines[$use] = $this->finishTool($agent);
        }

        $this->assertStringNotContainsString($next->id, $lines[2]);
        $this->assertStringContainsString(
            __('tasks.prompts.read_uses_left', ['task' => $next->id, 'left' => 2]),
            $lines[3],
        );
    }

    public function test_tools_that_end_side_by_side_give_each_count_once(): void
    {
        $agent = $this->agentActor();
        $next = $this->nextTaskOf($agent);

        foreach (range(1, 5) as $use) {
            $this->requestWrite($agent);
        }

        $lines = array_map(fn (int $use): string => $this->finishTool($agent), range(1, 3));

        $this->assertStringContainsString(
            __('tasks.prompts.read_uses_left', ['task' => $next->id, 'left' => 0]),
            $lines[0],
        );
        $this->assertStringNotContainsString($next->id, $lines[1]);
        $this->assertStringNotContainsString($next->id, $lines[2]);
    }

    public function test_the_setting_changes_the_uses_and_a_task_set_aside_holds_nothing(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(TasksRootState::TOOL_USES_BEFORE_READING, 1));

        $agent = $this->agentActor();
        $next = $this->nextTaskOf($agent);

        $this->requestWrite($agent);

        $this->assertSame(HookDecision::Deny, $this->requestWrite($agent)->decision);

        $this->changeStatus($agent, $next, TaskStatus::Blocked);

        $this->assertNotSame(HookDecision::Deny, $this->requestWrite($agent)->decision);
    }

    public function test_a_task_given_to_another_agent_holds_nothing_for_the_one_that_had_it(): void
    {
        $agent = $this->agentActor();
        $next = $this->nextTaskOf($agent);

        $this->assertTrue($this->hasTaskToRead($agent));

        $holderId = $this->agentActor()->actorId();
        $command = new AssignTaskCommand($next->id, AssignTaskData::new($holderId));

        $this->asActor($agent, fn (): mixed => $this->dispatch($command));

        $this->assertFalse($this->hasTaskToRead($agent));
    }

    public function test_a_deleted_task_holds_nothing(): void
    {
        $agent = $this->agentActor();
        $next = $this->nextTaskOf($agent);

        $this->asActor($agent, fn (): mixed => $this->dispatch(new DeleteTaskCommand($next->id)));

        $this->assertFalse($this->hasTaskToRead($agent));
    }

    /**
     * Whether the agent still has to read a task.
     */
    private function hasTaskToRead(Actor $agent): bool
    {
        return ActorFrame::query()->forActor($agent->actorId())->forTypes(['tasks.read'])->exists();
    }

    /**
     * The task the journal starts for the agent once it finished its first.
     */
    private function nextTaskOf(Actor $agent): TaskResource
    {
        Queue::fake([StartWithNotice::class]);
        $this->workInRun($agent, 'turn');

        $first = $this->taskOf($agent, 'Fix the socket');
        $next = $this->taskOf($agent, 'Write the guide');

        $this->changeStatus($agent, $first, TaskStatus::Started);
        $this->changeStatus($agent, $first, TaskStatus::Completed);

        $this->assertStringContainsString($next->id, $this->finishTool($agent));

        return $next;
    }

    /**
     * An open task of the agent.
     */
    private function taskOf(Actor $agent, string $title): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'Do it well.'));

        return $this->asActor($agent, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * Puts the task in the status, as the agent.
     */
    private function changeStatus(Actor $agent, TaskResource $task, TaskStatus $status): void
    {
        $command = $status === TaskStatus::Blocked
            ? new BlockTaskCommand($task->id, BlockTaskData::new('So.'))
            : new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus($status));

        $this->asActor($agent, fn (): mixed => $this->dispatch($command));
    }

    /**
     * The answer to the agent asking to write a file.
     */
    private function requestWrite(Actor $agent): HookResponse
    {
        return $this->callHook($agent, 'PreToolUse');
    }

    /**
     * What the agent reads after it wrote a file; nothing for no lines.
     */
    private function finishTool(Actor $agent): string
    {
        return $this->callHook($agent, 'PostToolUse')->context->getOrElse('');
    }

    /**
     * The answer to a hook of the agent about writing a file.
     */
    private function callHook(Actor $agent, string $event): HookResponse
    {
        $command = new ListenHookCommand($agent->actorId(), new HookCall($event, [], ToolType::Write));

        return $this->asActor($agent, fn (): HookResponse => $this->dispatch($command));
    }
}
