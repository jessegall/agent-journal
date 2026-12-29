<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalServer;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateTaskTool::class)]
final class UpdateTaskToolTest extends EngineTestCase
{
    use SeedsTasks;

    private const string TITLE = 'Fix the socket';

    public function test_the_status_and_outcome_change(): void
    {
        $task = $this->task();

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => 'completed',
            'outcome' => 'Fixed.',
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'completed',
            'outcome' => 'Fixed.',
            'title' => self::TITLE,
        ]);
    }

    public function test_an_agent_cannot_set_a_check_command(): void
    {
        $task = $this->task();

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => 'blocked',
            'reason' => 'Waits for the build.',
            'check' => 'test -f build/done',
        ]);

        $this->assertDatabaseMissing('task_waits', ['task_id' => $task->id]);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($task->id)->status);
    }

    public function test_the_overview_of_a_started_task_arrives_whole_as_that_of_its_own_tool_does(): void
    {
        $metadata = array_map(
            fn (string $tool): array => $this->app->make($tool)->toArray()['_meta'],
            [UpdateTaskTool::class, TaskOverviewTool::class],
        );

        $this->assertSame([[...WholeOutput::META, ...AlwaysLoaded::META], WholeOutput::META], $metadata);
    }
}
