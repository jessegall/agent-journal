<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[Tests(ReadMessageCommand::class)]
final class ReadMessageTest extends EngineTestCase
{
    public function test_opening_a_message_records_its_reader_once(): void
    {
        $writer = $this->actor();
        $reader = KeyedActor::fresh();
        $inbox = $this->inboxWith($writer, $reader);
        $message = $this->domain(InboxesStore::class)->createMessage($writer, $inbox->id, new CreateMessageData('Hello'));
        $this->recordEvents();

        $this->dispatch(new ReadMessageCommand($reader->getKey(), $inbox->id, $message->id));
        $this->dispatch(new ReadMessageCommand($reader->getKey(), $inbox->id, $message->id));

        $this->assertDatabaseCount('message_readers', 1);
        $this->assertRaised(MessageRead::class, fn (MessageRead $event) => $event->readerId === $reader->getKey());
    }

    public function test_a_message_of_another_inbox_is_not_found(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $other = $this->inboxWith($writer);
        $message = $this->domain(InboxesStore::class)->createMessage($writer, $other->id, new CreateMessageData('Elsewhere'));

        $this->assertThrows(
            fn () => $this->dispatch(new ReadMessageCommand($writer->getKey(), $inbox->id, $message->id)),
            ModelNotFoundException::class,
        );
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
