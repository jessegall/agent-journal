<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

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

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(title: self::SAMPLE_FIX_THE_SOCKET, brief: new Some('It drops.'));
    }
}
