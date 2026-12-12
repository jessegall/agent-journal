<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(DeleteMessageCommand::class)]
final class DeleteMessageTest extends EngineTestCase
{
    public function test_the_message_goes(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesStore::class)->createMessage($writer, $inbox->id, CreateMessageData::from(['body' => 'Gone soon']));
        $this->recordEvents();

        $this->dispatch(new DeleteMessageCommand($inbox->id, $message->id));

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertRaised(MessageDeleted::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), $members);
    }
}
