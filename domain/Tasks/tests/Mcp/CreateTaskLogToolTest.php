<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(CreateTaskLogTool::class)]
final class CreateTaskLogToolTest extends EngineTestCase
{
    public function test_a_log_line_is_written(): void
    {
        $task = $this->task();

        JournalServer::tool(CreateTaskLogTool::class, ['task' => $task->id, 'text' => 'Started.', 'important' => true])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('task_logs', ['task_id' => $task->id, 'text' => 'Started.', 'is_important' => true]);
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
