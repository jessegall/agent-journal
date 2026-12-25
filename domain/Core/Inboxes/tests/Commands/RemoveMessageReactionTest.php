<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageReactionRemoved;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RemoveMessageReactionCommand::class)]
final class RemoveMessageReactionTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_reaction_is_taken_back_and_one_never_given_changes_nothing(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$actor]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $inboxes->addReaction($inbox->id, $message->id, Reaction::Heart);

        $this->recordEvents();

        $this->dispatch(
            new RemoveMessageReactionCommand($inbox->id, $message->id, MessageReactionData::new(Reaction::Heart)),
        );

        $this->dispatch(
            new RemoveMessageReactionCommand($inbox->id, $message->id, MessageReactionData::new(Reaction::Eyes)),
        );

        $this->assertDatabaseCount('message_reactions', 0);
        $this->assertRaised(MessageReactionRemoved::class);
    }
}
