<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Events\MessageDeleted;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(DeleteMessageCommand::class)]
final class DeleteMessageTest extends EngineTestCase
{
    public function test_the_message_goes(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesDomain::class)->createMessage($writer, $inbox->id, new CreateMessageData('Gone soon'));
        $this->recordEvents();

        $this->dispatch(new DeleteMessageCommand($writer->getKey(), $inbox->id, $message->id));

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertRaised(MessageDeleted::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
