<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\States\Models\ActorFrame;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\LogReminderState;
use Domain\Tasks\States\NextTaskState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\TaskFocusReader;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TasksRootState::class)]
final class TasksRootStateTest extends EngineTestCase
{
    use CallsHooksWithTasks;

    public function test_an_upgrade_keeps_queued_task_work_and_log_progress(): void
    {
        $this->actor();

        $agent = $this->agentActor();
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

    public function test_the_reminder_comes_again_only_once_as_many_tasks_were_added(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $change = UpdateTaskData::fromTaskStatus(TaskStatus::Started);
        $remindedAt = [];

        foreach (range(1, 10) as $number) {
            $task = $this->taskOf($agent, "Task {$number}");

            $this->asActor($agent, fn () => $this->dispatch(new UpdateTaskCommand($task->id, $change)));

            if (str_contains($this->linesAfter($agent, ToolType::Shell), 'started tasks')) {
                $remindedAt[] = $number;
            }
        }

        $this->assertSame([5, 10], $remindedAt);
    }

    private function change(string $taskId, UpdateTaskData $change): void
    {
        $this->dispatch(new UpdateTaskCommand($taskId, $change));
    }

    /**
     * The tasks the state of the agent keeps, the one in focus first.
     *
     * @return list<string>
     */
    private function startedIdsOf(Actor $agent): array
    {
        $frame = ActorFrame::query()->forActor($agent->actorId())->forTypes(['tasks.root'])->sole();

        return $frame->data['startedTaskIds'];
    }
}
