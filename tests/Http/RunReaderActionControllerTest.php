<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Controllers\RunReaderActionController;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksStore;

#[Tests(RunReaderActionController::class)]
final class RunReaderActionControllerTest extends EngineTestCase
{
    public function test_an_action_runs_its_command_on_the_record_and_goes_back_with_its_notice(): void
    {
        $this->actor();
        $task = $this->domain(TasksStore::class)->create(new CreateTaskData('Fix the socket', 'It drops.'));
        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Started]);

        $response = $this->from("/tasks/{$task->id}")->post($address);

        $started = Task::query()->findOrFail($task->id)->asResource();
        $response->assertRedirect("/tasks/{$task->id}")->assertInertiaFlash('notice', $started->actionNotice());
        $this->assertSame(TaskStatus::Started, $started->status);
    }

    public function test_a_value_the_command_refuses_comes_back_as_an_error(): void
    {
        $this->actor();
        $task = $this->domain(TasksStore::class)->create(new CreateTaskData('Fix the socket', 'It drops.'));
        $this->withExceptionHandling();
        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => 'paused']);

        $this->from("/tasks/{$task->id}")->post($address)->assertSessionHasErrors('status');
    }

    public function test_a_command_no_handler_runs_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->post('/actions/RemoveEverythingCommand')->assertNotFound();
    }

    public function test_an_action_without_a_record_takes_its_values_from_the_address(): void
    {
        $this->actor();
        $task = $this->domain(TasksStore::class)->create(new CreateTaskData('Fix the socket', 'It drops.'));
        $record = "task:{$task->id}";
        $address = ReaderActionAddress::withoutRecord(CreateCommentCommand::class, ['record' => $record]);

        $this->post($address, ['text' => 'Seen.']);

        $this->assertDatabaseHas('comments', ['record' => $record, 'text' => 'Seen.']);
    }
}
