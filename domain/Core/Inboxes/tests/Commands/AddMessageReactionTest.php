<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddMessageReactionCommand::class)]
final class AddMessageReactionTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_reaction_is_given_once_per_actor_and_emoji(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$actor]);
        $message = $inboxes->send($inbox->id, 'Hello');
        $data = MessageReactionData::new(Reaction::ThumbsUp);

        $this->recordEvents();

        $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data));
        $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data));

        $this->assertDatabaseCount('message_reactions', 1);

        $this->assertRaised(
            MessageReactionAdded::class,
            static fn (MessageReactionAdded $event): bool => $event->writerId === $actor->actorId(),
        );
    }

    public function test_a_reaction_of_another_member_acknowledges_the_message_for_that_member(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$writer, $reader]);
        $message = $inboxes->send($inbox->id, 'Hello');
        $data = MessageReactionData::new(Reaction::ThumbsUp);

        $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data));

        $this->asActor(
            $reader,
            fn () => $this->dispatch(new AddMessageReactionCommand($inbox->id, $message->id, $data)),
        );

        $this->assertDatabaseCount('message_receipts', 1);

        $this->assertDatabaseMissing('message_receipts', [
            'actor_id' => $reader->actorId(),
            'settled_at' => null,
        ]);
    }
}
