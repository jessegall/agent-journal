<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalServer;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Resources\TaskResource;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateTaskTool::class)]
final class UpdateTaskToolTest extends EngineTestCase
{
    private const string SAMPLE_FIX_THE_SOCKET = 'Fix the socket';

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
            'title' => self::SAMPLE_FIX_THE_SOCKET,
        ]);
    }

    public function test_the_overview_of_a_started_task_arrives_whole_as_that_of_its_own_tool_does(): void
    {
        $metadata = array_map(
            fn (string $tool): array => $this->app->make($tool)->toArray()['_meta'],
            [UpdateTaskTool::class, TaskOverviewTool::class],
        );

        $this->assertSame([WholeOutput::META, WholeOutput::META], $metadata);
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: self::SAMPLE_FIX_THE_SOCKET, brief: 'It drops.')),
        );
    }
}
