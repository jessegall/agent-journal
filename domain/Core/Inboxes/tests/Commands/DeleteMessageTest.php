<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[CommandTest(DeleteMessageCommand::class)]
final class DeleteMessageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_message_goes(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->createMessage($inbox->id, CreateMessageData::from(['body' => 'Gone soon']));

        $this->recordEvents();

        $this->dispatch(new DeleteMessageCommand($inbox->id, $message->id));

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertRaised(MessageDeleted::class);
    }
}
