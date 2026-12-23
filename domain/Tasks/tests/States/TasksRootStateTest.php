<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\States\Models\ActorFrame;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\States\LogReminderState;
use Domain\Tasks\States\NextTaskState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(TasksRootState::class)]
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
            'subagentEdits' => ['child' => 2],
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
        $this->assertSame(['child' => 2], $logFrame->data['subagentEdits']);

        $this->assertNotSame(HookDecision::Deny, $this->callHook($agent, 'Stop', ToolType::Other)->decision);
        $this->assertStringContainsString($task->id, $this->linesAfter($agent, ToolType::Journal));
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
}
