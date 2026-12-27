<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateTaskLogTool::class)]
final class CreateTaskLogToolTest extends EngineTestCase
{
    use SeedsTasks;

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
}
