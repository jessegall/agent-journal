<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\MessageFilters;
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
            fn () => $inboxes->send($inbox->id, 'Seen'),
        );

        $inboxes->findMessages(MessageFilters::inInbox($inbox->id)->unreadBy($reader));

        $this->recordEvents();

        $this->dispatch(new RemoveMessageReaderCommand($inbox->id, $message->id));

        $this->assertDatabaseCount('message_readers', 0);
        $this->assertRaised(MessageReaderRemoved::class);
    }
}
