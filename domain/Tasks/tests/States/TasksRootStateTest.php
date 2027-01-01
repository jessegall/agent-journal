<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskHandedOut;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\LogReminderState;
use Domain\Tasks\States\NextTaskState;
use Domain\Tasks\States\ReadTaskState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\TaskFocusReader;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TasksRootState::class)]
final class TasksRootStateTest extends EngineTestCase
{
    use CallsHooksWithTasks;

    #[TestWith([true, true])]
    #[TestWith([true, false])]
    #[TestWith([false, true])]
    public function test_only_a_task_it_still_has_started_is_to_be_read(bool $isItsOwn, bool $isStarted): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $holder = $isItsOwn ? $agent : $this->agentActor();
        $task = $this->taskOf($holder, 'Write the docs');

        if ($isStarted) {
            $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
        }

        $this->linesAfter($agent, ToolType::Journal);
        event(new TaskHandedOut($task->id, $agent->actorId()));

        $this->assertSame($isItsOwn && $isStarted, $this->isOnStackOf($agent, ReadTaskState::class));
    }

    public function test_an_upgrade_keeps_queued_task_work_and_log_progress(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $this->putInTurn($agent);
        $task = $this->taskOf($agent, 'Write the docs');

        $this->linesAfter($agent, ToolType::Journal);

        ActorFrame::query()->forActor($agent->actorId())->forTypes(['tasks.root'])->sole()->saveData([
            'edits' => 3,
            'needsNextTask' => true,
            'hasWorkedSinceOpenTaskNudge' => false,
            'refusedFor' => $task->id,
            'changedStatus' => 'completed',
        ]);

        $file = base_path('domain/Tasks/database/migrations/2027_01_08_100000_split_task_frames.php');
        $migration = require $file;

        $migration->up();

        $this->assertTrue($this->isOnStackOf($agent, NextTaskState::class));
        $this->assertTrue($this->isOnStackOf($agent, LogReminderState::class));

        $logFrame = ActorFrame::query()->forActor($agent->actorId())->forTypes(['tasks.log'])->sole();

        $this->assertSame(3, $logFrame->data['edits']);

        $this->assertNotSame(HookDecision::Deny, $this->callHook($agent, 'Stop', ToolType::Other)->decision);
        $this->assertStringContainsString($task->id, $this->linesAfter($agent, ToolType::Journal));
    }

    public function test_the_parent_is_told_when_its_child_blocks_a_task_that_nothing_opens(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $task = $this->taskOf($child, 'Write the docs');

        $this->asActor($child, fn () => $this->dispatch(
            new BlockTaskCommand($task->id, BlockTaskData::new('Nobody knows.')),
        ));

        $told = $this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertStringContainsString("{$child->name} blocked task {$task->number}", $told);
    }

    public function test_the_parent_is_not_told_of_a_block_that_opens_by_itself(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $task = $this->taskOf($child, 'Write the docs');
        $awaited = $this->taskOf($child, 'Fix the socket');

        $this->asActor($child, fn () => $this->dispatch(
            new BlockTaskCommand($task->id, BlockTaskData::new('Later.', ["task:{$awaited->id}"])),
        ));

        $told = $this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertStringNotContainsString('nothing opens it', $told);
    }

    public function test_the_stop_of_the_turn_an_agent_was_woken_for_notes_that_it_heard(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Write the docs');

        $this->change($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $news = new NotifyTaskChange($task->id, $agent->actorId(), $agent->actorId(), TaskNews::StillStarted);

        $this->callHook($agent, 'Stop', ToolType::Other);

        $before = Task::query()->findOrFail($task->id)->is_woken;

        $this->app->call([$news, 'handle']);
        $this->callHook($agent, 'Stop', ToolType::Other);

        $this->assertFalse($before);
        $this->assertTrue(Task::query()->findOrFail($task->id)->is_woken);
    }

    public function test_a_woken_turn_that_breaks_off_without_a_stop_counts_at_the_next_wake(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Write the docs');

        $this->change($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $news = new NotifyTaskChange($task->id, $agent->actorId(), $agent->actorId(), TaskNews::StillStarted);

        $this->app->call([$news, 'handle']);
        $this->app->call([$news, 'handle']);

        $beforeItsTurn = Task::query()->findOrFail($task->id)->is_woken;

        $this->callHook($agent, 'UserPromptSubmit', ToolType::Other);
        $this->app->call([$news, 'handle']);

        $this->assertFalse($beforeItsTurn);
        $this->assertTrue(Task::query()->findOrFail($task->id)->is_woken);
    }

    public function test_the_task_started_last_is_in_focus_until_it_ends_and_then_the_one_before(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $first = $this->taskOf($agent, 'Write the docs');
        $second = $this->taskOf($agent, 'Fix the socket');

        $this->change($second->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        $this->change($first->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->assertSame([$first->id, $second->id], $this->startedIdsOf($agent));

        $this->change($second->id, UpdateTaskData::new(brief: 'Now with a lamp.'));

        $this->assertSame([$first->id, $second->id], $this->startedIdsOf($agent));
        $this->assertSame($first->id, $this->app->make(TaskFocusReader::class)->focusOf($agent)->get()->id);

        $this->change($first->id, UpdateTaskData::fromTaskStatus(TaskStatus::Testing));

        $this->assertSame([$second->id], $this->startedIdsOf($agent));
        $this->assertSame($second->id, $this->app->make(TaskFocusReader::class)->focusOf($agent)->get()->id);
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
        $data = UpdateTaskData::new(status: $status);

        for ($number = 1; $number <= $many; $number++) {
            $this->assertStringNotContainsString($words, $this->linesAfter($agent, ToolType::Shell));

            $task = $this->taskOf($agent, "Task {$number}");

            $this->asActor($agent, fn () => $this->dispatch(new UpdateTaskCommand($task->id, $data)));
        }

        $this->assertStringContainsString("{$many} {$words}", $this->linesAfter($agent, ToolType::Shell));
        $this->assertStringNotContainsString($words, $this->linesAfter($agent, ToolType::Shell));
        $this->assertNotSame(HookDecision::Deny, $this->requestTool($agent, ToolType::Write)->decision);
    }

    public function test_the_reminder_comes_again_only_once_as_many_tasks_were_added(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $data = UpdateTaskData::fromTaskStatus(TaskStatus::Started);
        $remindedAt = [];

        foreach (range(1, 10) as $number) {
            $task = $this->taskOf($agent, "Task {$number}");

            $this->asActor($agent, fn () => $this->dispatch(new UpdateTaskCommand($task->id, $data)));

            if (str_contains($this->linesAfter($agent, ToolType::Shell), 'started tasks')) {
                $remindedAt[] = $number;
            }
        }

        $this->assertSame([5, 10], $remindedAt);
    }

    /**
     * @param  string  $taskId
     * @param  UpdateTaskData  $change
     * @return void
     */
    private function change(string $taskId, UpdateTaskData $change): void
    {
        $this->dispatch(new UpdateTaskCommand($taskId, $change));
    }

    /**
     * The tasks the state of the agent keeps, the one in focus first.
     *
     * @param  Actor  $agent
     * @return list<string>
     */
    private function startedIdsOf(Actor $agent): array
    {
        $frame = ActorFrame::query()->forActor($agent->actorId())->forTypes(['tasks.root'])->sole();

        return $frame->data['startedTaskIds'];
    }
}
