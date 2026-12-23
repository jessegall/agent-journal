<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteMessageCommand::class)]
final class DeleteMessageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_message_goes(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Gone soon');

        $this->recordEvents();

        $this->dispatch(new DeleteMessageCommand($inbox->id, $message->id));

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);

        $this->assertRaised(
            MessageDeleted::class,
            static fn (MessageDeleted $event): bool => $event->memberActorIds === [$writer->actorId()],
        );
    }
}
