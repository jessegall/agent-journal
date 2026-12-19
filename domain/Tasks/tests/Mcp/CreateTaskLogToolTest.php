<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[ToolTest(CreateTaskLogTool::class)]
final class CreateTaskLogToolTest extends EngineTestCase
{
    public function test_a_log_line_is_written(): void
    {
        $task = $this->task();

        JournalServer::tool(CreateTaskLogTool::class, [
            'task' => $task->id,
            'text' => 'Started.',
            'important' => true,
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('task_logs', [
            'task_id' => $task->id,
            'text' => 'Started.',
            'is_important' => true,
        ]);
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(title: 'Fix the socket', brief: new Some('It drops.'));
    }
}
