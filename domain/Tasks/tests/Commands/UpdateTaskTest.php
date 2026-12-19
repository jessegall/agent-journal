<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Resources\TaskResource;

#[CommandTest(UpdateTaskCommand::class)]
final class UpdateTaskTest extends EngineTestCase
{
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

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: self::SAMPLE_FIX_THE_SOCKET, brief: 'It drops.')),
        );
    }
}
