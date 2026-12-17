<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\InboxesApi;

#[CommandTest(AddMessageReactionCommand::class)]
final class AddMessageReactionTest extends EngineTestCase
{
    public function test_a_reaction_is_given_once_per_actor_and_emoji(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$actor]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));
        $data = MessageReactionData::from(['reaction' => Reaction::ThumbsUp]);

        $this->recordEvents();

        $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data));
        $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data));

        $this->assertDatabaseCount('message_reactions', 1);
        $this->assertRaised(MessageReactionAdded::class);
    }

    public function test_a_reaction_of_another_member_acknowledges_the_message_for_that_member(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$writer, $reader]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));
        $data = MessageReactionData::from(['reaction' => Reaction::ThumbsUp]);

        $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data));
        $this->asActor($reader, fn () => $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data)));

        $this->assertDatabaseCount('message_receipts', 1);
        $this->assertDatabaseMissing('message_receipts', ['actor_id' => $reader->getKey(), 'answered_at' => null]);
    }
}
