<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\ReadTask\ReadTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Events\TaskRead;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReadTaskCommand::class)]
final class ReadTaskTest extends EngineTestCase
{
    public function test_a_task_is_given_whole_and_says_who_read_it(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $reader = $this->newActor();

        $this->recordEvents();

        $read = $this->asActor($reader, fn (): array => $this->dispatch(new ReadTaskCommand($task->id)));

        $this->assertSame('It drops.', $read['brief']);
        $this->assertRaised(TaskRead::class, static fn (TaskRead $event): bool => $event->taskId === $task->id
            && $event->readerId === $reader->actorId());
    }

    public function test_a_task_that_is_gone_is_read_by_nobody(): void
    {
        $this->actor();
        $this->recordEvents();

        $missing = new ReadTaskCommand('01arz3ndektsv4rrffq69g5fav');

        $this->assertThrows(fn () => $this->dispatch($missing), ModelNotFoundException::class);
        $this->assertNotRaised(TaskRead::class);
    }
}
