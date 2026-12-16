<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Records\Exceptions\RecordNumberUnknown;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\CommandTool;
use App\Mcp\JournalServer;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\TasksApi;

#[Tests(CommandTool::class)]
final class CommandToolTest extends EngineTestCase
{
    public function test_a_tool_fills_its_command_from_its_arguments(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => '',
        ]));

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => TaskStatus::Started->value,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => TaskStatus::Started]);
    }

    public function test_a_value_the_data_refuses_comes_back_with_its_name(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => '',
        ]));

        $title = str_repeat('a', 201);

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'title' => $title,
        ])->assertHasErrors(['title']);

        JournalServer::tool(UpdateTaskTool::class, ['task' => $task->id, 'title' => ' '])->assertHasErrors(['title']);
    }

    public function test_a_call_without_an_argument_the_command_needs_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(DeleteTaskTool::class, [])->assertHasErrors();
    }

    public function test_a_record_is_named_by_the_number_the_list_gives(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => '',
        ]));

        JournalServer::tool(IndexTasksTool::class, [])->assertSee("\"task\":{$task->number}");

        foreach ([
            $task->number,
            (string) $task->number,
        ] as $number) {
            JournalServer::tool(UpdateTaskTool::class, [
                'task' => $number,
                'title' => "Named {$number}",
            ])->assertHasNoErrors();
        }

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => "Named {$task->number}"]);
    }

    public function test_a_number_no_record_has_is_refused_by_its_type_and_number(): void
    {
        $this->actor();

        JournalServer::tool(DeleteTaskTool::class, ['task' => 404])
            ->assertHasErrors([RecordNumberUnknown::for('task', 404)->getMessage()]);
    }
}
