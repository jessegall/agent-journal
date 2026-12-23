<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateMessageCommand::class)]
final class UpdateMessageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_writer_changes_the_body(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Draft');

        $this->recordEvents();

        $this->dispatch(
            new UpdateMessageCommand($inbox->id, $message->id, UpdateMessageData::new('Final')),
        );

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'body' => 'Final',
            'version' => 2,
        ]);

        $this->assertRaised(
            MessageUpdated::class,
            static fn (MessageUpdated $event): bool => $event->memberActorIds === [$writer->actorId()],
        );
    }

    public function test_the_same_text_is_no_new_version(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Draft');

        $this->dispatch(new UpdateMessageCommand($inbox->id, $message->id, UpdateMessageData::new('Draft')));

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'version' => 1,
        ]);
    }

    public function test_another_actor_changes_the_body_too(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Mine');
        $command = new UpdateMessageCommand($inbox->id, $message->id, UpdateMessageData::new('Theirs'));

        $this->actor();

        $this->dispatch($command);

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'body' => 'Theirs',
        ]);
    }
}
