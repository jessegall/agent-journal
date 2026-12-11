<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Data\MessageReactionData;
use Domain\Inboxes\Enums\Reaction;
use Domain\Inboxes\Events\MessageReactionRemoved;
use Domain\Inboxes\InboxesStore;

#[Tests(RemoveMessageReactionCommand::class)]
final class RemoveMessageReactionTest extends EngineTestCase
{
    public function test_a_reaction_is_taken_back_and_one_never_given_changes_nothing(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create($actor, new CreateInboxData('Team'), [$actor]);
        $message = $inboxes->createMessage($actor, $inbox->id, new CreateMessageData('Hello'));
        $inboxes->addReaction($actor, $inbox->id, $message->id, Reaction::Heart);
        $this->recordEvents();

        $this->dispatch(new RemoveMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, new MessageReactionData(Reaction::Heart)));
        $this->dispatch(new RemoveMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, new MessageReactionData(Reaction::Eyes)));

        $this->assertDatabaseCount('message_reactions', 0);
        $this->assertRaised(MessageReactionRemoved::class);
    }
}
