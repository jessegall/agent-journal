<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(RemoveMessageReaderCommand::class)]
final class RemoveMessageReaderTest extends EngineTestCase
{
    public function test_a_read_message_becomes_unread(): void
    {
        $writer = $this->newActor();
        $inbox = $this->inboxWith($writer, $this->actor());
        $inboxes = $this->domain(InboxesApi::class);

        $message = $this->asActor(
            $writer,
            fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Seen'])),
        );

        $inboxes->read($inbox->id);

        $this->recordEvents();

        $this->dispatch(new RemoveMessageReaderCommand($inbox->id, $message->id));

        $this->assertDatabaseCount('message_readers', 0);
        $this->assertRaised(MessageReaderRemoved::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), $members);
    }
}
