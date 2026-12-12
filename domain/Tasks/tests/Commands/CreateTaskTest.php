<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Exceptions\TaskRefused;

#[Tests(CreateTaskCommand::class)]
final class CreateTaskTest extends EngineTestCase
{
    private const string SAMPLE_FIX_THE_SOCKET = 'Fix the socket';

    public function test_a_task_opens_with_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateTaskCommand($authenticatedActorId, CreateTaskData::from([
            'title' => ' Fix the socket ',
            'brief' => 'It drops.',
        ])));

        $second = $this->dispatch(new CreateTaskCommand($authenticatedActorId, CreateTaskData::from([
            'title' => 'Write the docs',
            'brief' => '',
        ])));

        $this->assertSame([self::SAMPLE_FIX_THE_SOCKET, TaskStatus::Open], [$first->title, $first->status]);
        $this->assertTrue($first->outcome->isEmpty());
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(TaskCreated::class, fn (TaskCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $command = new CreateTaskCommand($this->actor()->getKey(), CreateTaskData::from([
            'title' => '  ',
            'brief' => 'No title',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), TaskRefused::class);
        $this->assertDatabaseCount('tasks', 0);
    }
}
