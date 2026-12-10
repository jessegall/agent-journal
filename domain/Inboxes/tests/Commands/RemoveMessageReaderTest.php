<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Events\MessageReaderRemoved;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(RemoveMessageReaderCommand::class)]
final class RemoveMessageReaderTest extends EngineTestCase
{
    public function test_a_read_message_becomes_unread(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $inboxes = $this->domain(InboxesDomain::class);
        $message = $inboxes->createMessage($writer, $inbox->id, new CreateMessageData('Seen'));
        $inboxes->readMessage($writer, $inbox->id, $message->id);
        $this->recordEvents();

        $this->dispatch(new RemoveMessageReaderCommand($writer->getKey(), $inbox->id, $message->id));

        $this->assertDatabaseCount('message_readers', 0);
        $this->assertRaised(MessageReaderRemoved::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
