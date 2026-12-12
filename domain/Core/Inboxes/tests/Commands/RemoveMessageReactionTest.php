<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageReactionRemoved;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(RemoveMessageReactionCommand::class)]
final class RemoveMessageReactionTest extends EngineTestCase
{
    public function test_a_reaction_is_taken_back_and_one_never_given_changes_nothing(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$actor]);
        $message = $inboxes->createMessage($actor, $inbox->id, CreateMessageData::from(['body' => 'Hello']));
        $inboxes->addReaction($actor, $inbox->id, $message->id, Reaction::Heart);
        $this->recordEvents();

        $this->dispatch(new RemoveMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, MessageReactionData::from(['reaction' => Reaction::Heart])));
        $this->dispatch(new RemoveMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, MessageReactionData::from(['reaction' => Reaction::Eyes])));

        $this->assertDatabaseCount('message_reactions', 0);
        $this->assertRaised(MessageReactionRemoved::class);
    }
}
