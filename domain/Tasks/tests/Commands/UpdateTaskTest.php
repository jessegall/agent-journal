<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateTaskCommand::class)]
final class UpdateTaskTest extends EngineTestCase
{
    /**
     * The sample fix the socket.
     */
    private const string SAMPLE_FIX_THE_SOCKET = 'Fix the socket';

    public function test_the_segments_given_change_and_the_rest_stays(): void
    {
        $task = $this->task();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)),
        );

        $this->assertSame([self::SAMPLE_FIX_THE_SOCKET, TaskStatus::Started], [$updated->title, $updated->status]);
        $this->assertRaised(TaskUpdated::class, fn (TaskUpdated $event) => $event->status->is(TaskStatus::Started));
    }

    public function test_a_new_task_is_of_normal_priority_and_takes_another_and_a_complexity(): void
    {
        $task = $this->task();

        $this->assertSame(TaskPriority::Normal->value, $task->priority);
        $this->assertTrue($task->complexity->isEmpty());

        $updated = $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(priority: 33, complexity: 4)));

        $this->assertSame([33, 4], [$updated->priority, $updated->complexity->get()]);
    }

    public function test_a_priority_or_complexity_outside_its_range_is_refused(): void
    {
        $this->assertThrows(fn () => UpdateTaskData::new(priority: 51), ValidationException::class);
        $this->assertThrows(fn () => UpdateTaskData::new(complexity: 6), ValidationException::class);
    }

    public function test_an_ended_task_keeps_its_outcome_and_only_reopens(): void
    {
        $task = $this->task();
        $actor = $this->actor()->actorId();

        $data = UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'Fixed.');

        $ended = $this->dispatch(new UpdateTaskCommand($task->id, $data));
        $restarted = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->assertSame('Fixed.', $ended->outcome->get());
        $this->assertThrows(fn () => $this->dispatch($restarted), TaskRefused::class);

        $reopened = $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Open)));

        $this->assertSame(TaskStatus::Open, $reopened->status);
        $this->assertTrue($reopened->outcome->isEmpty());
    }

    public function test_a_blocked_task_keeps_its_reason_until_its_status_changes(): void
    {
        $task = $this->task();

        $blocked = $this->dispatch(
            new UpdateTaskCommand(
                $task->id,
                UpdateTaskData::new(status: TaskStatus::Blocked, outcome: 'It waits for the release.'),
            ),
        );
        $renamed = $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(title: 'Fix both sockets')));
        $started = $this->dispatch(
            new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)),
        );

        $this->assertSame('It waits for the release.', $blocked->outcome->get());
        $this->assertSame('It waits for the release.', $renamed->outcome->get());
        $this->assertTrue($started->outcome->isEmpty());
    }

    /**
     * @return TaskResource
     */
    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: self::SAMPLE_FIX_THE_SOCKET, brief: 'It drops.')),
        );
    }

    public function test_a_record_the_brief_or_the_outcome_names_is_linked_to_the_task(): void
    {
        $this->actor();

        $first = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Fix the socket')));
        $second = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Write the docs')));
        $brief = "After task {$first->number}.";
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Release', $brief)));

        $this->assertSame([$first->id], $this->tasksNamedIn($task->id));

        $data = UpdateTaskData::new(brief: "After task {$second->number}, as task {$task->number} says.");

        $this->dispatch(new UpdateTaskCommand($task->id, $data));

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $this->tasksNamedIn($task->id));
    }

    /**
     * The ids of the tasks linked to the task.
     *
     * @param  string  $taskId
     * @return list<string>
     */
    private function tasksNamedIn(string $taskId): array
    {
        return $this->app->make(LinkReader::class)->idsLinkedTo(RecordReference::to(Task::class, $taskId), Task::class);
    }
}
