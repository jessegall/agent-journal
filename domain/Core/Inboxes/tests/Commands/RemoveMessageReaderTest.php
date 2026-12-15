<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[CommandTest(RemoveMessageReaderCommand::class)]
final class RemoveMessageReaderTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_read_message_becomes_unread(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inbox = $this->inboxWith($writer, $reader);
        $inboxes = $this->domain(InboxesApi::class);

        $message = $this->asActor(
            $writer,
            fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Seen'])),
        );

        $inboxes->read($inbox->id, $inboxes->unreadMessageIdsOf($inbox->id, $reader));

        $this->recordEvents();

        $this->dispatch(new RemoveMessageReaderCommand($inbox->id, $message->id));

        $this->assertDatabaseCount('message_readers', 0);
        $this->assertRaised(MessageReaderRemoved::class);
    }
}
