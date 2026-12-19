<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[CommandTest(ReadMessageCommand::class)]
final class ReadMessageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_opening_a_message_records_its_reader_once(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $inbox = $this->inboxWith($writer, $reader);
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Hello');

        $this->recordEvents();

        $this->asActor($reader, fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)));
        $this->asActor($reader, fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)));

        $this->assertDatabaseCount('message_readers', 1);
        $this->assertRaised(MessageRead::class, fn (MessageRead $event) => $event->readerId === $reader->actorId());
    }

    public function test_someone_outside_the_inbox_reads_it_too(): void
    {
        $writer = $this->actor();
        $stranger = $this->newActor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Open');

        $this->recordEvents();

        $this->asActor($stranger, fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)));

        $this->assertDatabaseCount('message_readers', 1);
        $this->assertRaised(MessageRead::class, fn (MessageRead $event) => $event->readerId === $stranger->actorId());
    }

    public function test_a_message_of_another_inbox_is_not_found(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $different = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->send($different->id, 'Elsewhere');

        $this->assertThrows(
            fn () => $this->dispatch(new ReadMessageCommand($inbox->id, $message->id)),
            ModelNotFoundException::class,
        );
    }
}
