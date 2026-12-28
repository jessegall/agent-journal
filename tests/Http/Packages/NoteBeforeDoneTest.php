<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Actions\ReaderActionAddress;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Tasks\NoteBeforeDone;
use Domain\TestExtension\TestExtensionDomain;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension keeps a task from being done until something of its own is there.
 */
#[TestSubject(NoteBeforeDone::class)]
final class NoteBeforeDoneTest extends EngineTestCase
{
    use SeedsAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);

        $this->actor();
    }

    public function test_an_agent_marks_its_task_done_only_once_the_extension_lets_it(): void
    {
        $agent = $this->agentActor();
        $task = $this->taskOf($agent);

        $arguments = ['task' => $task->id, 'status' => 'completed'];

        $this->asActor($agent, static fn (): TestResponse => JournalServer::tool(UpdateTaskTool::class, $arguments))
            ->assertHasErrors([__('test_extension.note_before_done')]);

        $this->assertThrows(fn () => $this->moveAs($agent, $task, TaskStatus::Completed), TaskRefused::class);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($task->id)->status);

        $this->post(ReaderActionAddress::withoutRecord(CreateTestNoteCommand::class), ['title' => 'Checked by Ada'])
            ->assertSessionHasNoErrors();

        $this->assertSame(TaskStatus::Completed, $this->moveAs($agent, $task, TaskStatus::Completed)->status);
    }

    public function test_an_agent_starts_changes_and_cancels_a_task_the_extension_keeps_from_done(): void
    {
        $agent = $this->agentActor();
        $task = $this->taskOf($agent);

        foreach ([TaskStatus::Started, TaskStatus::Testing, TaskStatus::Cancelled] as $status) {
            $this->assertSame($status, $this->moveAs($agent, $task, $status)->status);
        }
    }

    public function test_a_user_marks_the_task_done_as_the_extension_lets_users_through(): void
    {
        $task = $this->taskOf($this->agentActor());
        $data = UpdateTaskData::fromTaskStatus(TaskStatus::Completed);

        $this->assertSame(TaskStatus::Completed, $this->dispatch(new UpdateTaskCommand($task->id, $data))->status);
    }

    /**
     * An open task of the agent.
     */
    private function taskOf(Actor $agent): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.'));

        return $this->asActor($agent, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * Has the agent put the task in the status.
     */
    private function moveAs(Actor $agent, TaskResource $task, TaskStatus $status): TaskResource
    {
        $command = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus($status));

        return $this->asActor($agent, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
