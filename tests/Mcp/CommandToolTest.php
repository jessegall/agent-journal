<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\PasswordOnlyByUser;
use App\Engine\Records\Exceptions\RecordNamedByNumber;
use App\Engine\Records\Exceptions\RecordOfAnotherType;
use App\Engine\Sessions\Events\ToolRefused;
use App\Mcp\CommandTool;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\CreateTaskLogTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Laravel\Mcp\Request;
use Tests\Fixtures\ConfirmedActions\ClearShelfTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommandTool::class)]
final class CommandToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_tool_fills_its_command_from_its_arguments(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => TaskStatus::Started->value,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => TaskStatus::Started,
        ]);
    }

    public function test_a_value_the_data_refuses_comes_back_with_its_name(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        $title = str_repeat('a', 201);

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'title' => $title,
        ])->assertHasErrors(['title']);

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'title' => ' ',
        ])->assertHasErrors(['title']);
    }

    public function test_a_value_the_data_refuses_is_raised_as_a_refusal_for_the_run_that_called_the_tool(): void
    {
        $agent = $this->actor();
        $inbox = $this->openInbox('Garden', $agent);

        $this->workInRun($agent, $inbox->id);

        $this->recordEvents();

        $title = str_repeat('a', 201);

        JournalServer::tool(CreateTaskTool::class, [
            'title' => $title,
            'brief' => '',
        ])->assertHasErrors(['title']);

        $this->assertRaised(
            ToolRefused::class,
            static fn (ToolRefused $refused): bool => $refused->toolName === 'tasks_create'
                && str_contains($refused->reason, 'title'),
        );
    }

    public function test_a_call_without_an_argument_the_command_needs_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(DeleteTaskTool::class, [])->assertHasErrors();
    }

    public function test_the_list_gives_the_id_and_number_of_a_record_and_finds_it_by_its_number(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));
        $other = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Paint the door', brief: '')));

        JournalServer::tool(IndexTasksTool::class, ['number' => $task->number])
            ->assertSee(["\"id\":\"{$task->id}\"", "\"number\":{$task->number}", '"total":1'])
            ->assertDontSee($other->id);
    }

    public function test_an_id_written_with_its_type_is_taken_and_one_of_another_type_is_refused(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => "task:{$task->id}",
            'status' => TaskStatus::Testing->value,
        ])->assertHasNoErrors();

        JournalServer::tool(DeleteTaskTool::class, ['task' => "note:{$task->id}"])
            ->assertHasErrors([RecordOfAnotherType::for('task', "note:{$task->id}")->getMessage()]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => TaskStatus::Testing,
        ]);
    }

    public function test_a_number_no_record_has_is_refused_by_its_type_and_number(): void
    {
        $this->actor();

        JournalServer::tool(DeleteTaskTool::class, ['task' => 404])
            ->assertHasErrors([RecordNamedByNumber::for('task', '404')->getMessage()]);
    }

    public function test_a_change_answers_with_what_is_new_and_not_with_the_texts_of_the_agent(): void
    {
        $this->actor();

        $response = JournalServer::tool(CreateTaskTool::class, [
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
            'priority' => 30,
        ]);

        $task = Task::query()->sole();

        $response
            ->assertSee(["\"id\":\"{$task->id}\"", "\"number\":{$task->number}", '"status":"open"'])
            ->assertDontSee(['Fix the socket', 'It drops.', 'priority', 'createdAt', 'null']);

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => TaskStatus::Testing->value,
        ])
            ->assertSee('"status":"testing"')
            ->assertDontSee(['Fix the socket', 'It drops.']);

        JournalServer::tool(CreateTaskLogTool::class, [
            'task' => $task->id,
            'text' => 'Looked at the port.',
        ])
            ->assertSee("\"taskId\":\"{$task->id}\"")
            ->assertDontSee(['Looked at the port.', 'It drops.', 'root']);
    }

    public function test_an_agent_cannot_run_a_command_that_needs_the_password_of_a_user(): void
    {
        $this->makeOwner($this->actor());

        $tool = $this->app->make(ClearShelfTool::class);
        $request = new Request(['shelf' => 'Fiction']);

        $this->expectException(PasswordOnlyByUser::class);

        $tool->handle($request, $this->app->make(CommandBus::class));
    }
}
