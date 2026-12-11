<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Data\MessageReactionData;
use Domain\Inboxes\Enums\Reaction;
use Domain\Inboxes\Events\MessageReactionAdded;
use Domain\Inboxes\InboxesStore;

#[Tests(AddMessageReactionCommand::class)]
final class AddMessageReactionTest extends EngineTestCase
{
    public function test_a_reaction_is_given_once_per_actor_and_emoji(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create($actor, new CreateInboxData('Team'), [$actor]);
        $message = $inboxes->createMessage($actor, $inbox->id, new CreateMessageData('Hello'));
        $data = new MessageReactionData(Reaction::ThumbsUp);
        $this->recordEvents();

        $this->dispatch(new AddMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, $data));
        $this->dispatch(new AddMessageReactionCommand($actor->getKey(), $inbox->id, $message->id, $data));

        $this->assertDatabaseCount('message_reactions', 1);
        $this->assertRaised(MessageReactionAdded::class);
    }
}
