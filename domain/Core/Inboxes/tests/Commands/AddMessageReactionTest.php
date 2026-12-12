<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(AddMessageReactionCommand::class)]
final class AddMessageReactionTest extends EngineTestCase
{
    public function test_a_reaction_is_given_once_per_actor_and_emoji(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$actor]);
        $message = $inboxes->createMessage($actor, $inbox->id, CreateMessageData::from(['body' => 'Hello']));
        $data = MessageReactionData::from(['reaction' => Reaction::ThumbsUp]);
        $this->recordEvents();

        $this->dispatch(new AddMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, $data));
        $this->dispatch(new AddMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, $data));

        $this->assertDatabaseCount('message_reactions', 1);
        $this->assertRaised(MessageReactionAdded::class);
    }
}
