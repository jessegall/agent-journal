<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Exceptions\TaskRefused;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateTaskCommand::class)]
final class CreateTaskTest extends EngineTestCase
{
    use SeedsInbox;

    private const string SAMPLE_FIX_THE_SOCKET = 'Fix the socket';

    public function test_a_task_opens_with_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(' Fix the socket ', 'It drops.')));

        $second = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Write the docs', '')));

        $this->assertSame([self::SAMPLE_FIX_THE_SOCKET, TaskStatus::Open], [$first->title, $first->status]);
        $this->assertTrue($first->outcome->isEmpty());
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(TaskCreated::class, fn (TaskCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateTaskCommand(CreateTaskData::new('  ', 'No title'))),
            ValidationException::class,
        );

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_an_unwritable_explicit_chat_leaves_no_task(): void
    {
        $this->actor();
        $chat = $this->inboxWith($this->newActor());
        $data = CreateTaskData::new('Fix the socket');
        $command = new CreateTaskCommand($data, new Some($chat->id));

        $this->assertThrows(fn () => $this->dispatch($command), TaskRefused::class);
        $this->assertDatabaseCount('tasks', 0);
    }
}
