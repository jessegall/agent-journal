<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\CommandTool;
use App\Mcp\JournalServer;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\TasksApi;

#[Tests(CommandTool::class)]
final class CommandToolTest extends EngineTestCase
{
    public function test_a_tool_fills_its_command_from_its_arguments(): void
    {
        $this->actor();
        $task = $this->domain(TasksApi::class)->create(new CreateTaskData('Fix the socket', ''));

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => TaskStatus::Started->value,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => TaskStatus::Started]);
    }

    public function test_a_call_without_an_argument_the_command_needs_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(DeleteTaskTool::class, [])->assertHasErrors();
    }
}
