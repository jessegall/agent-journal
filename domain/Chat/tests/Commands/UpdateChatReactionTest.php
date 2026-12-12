<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\UpdateChatReaction\UpdateChatReactionCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(UpdateChatReactionCommand::class)]
final class UpdateChatReactionTest extends EngineTestCase
{
    public function test_a_reaction_is_added_and_a_second_one_takes_it_back(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $message = $inboxes->createMessage($actor, $chat->id, CreateMessageData::from(['body' => 'Hello']));
        $command = new UpdateChatReactionCommand($actor->getKey(), $chat->id, $message->id, MessageReactionData::from(['reaction' => Reaction::Party]));

        $this->dispatch($command);
        $isGiven = $inboxes->messageOf($chat->id, $message->id)->hasReactionFrom($actor, Reaction::Party);
        $this->dispatch($command);

        $this->assertTrue($isGiven);
        $this->assertFalse($inboxes->messageOf($chat->id, $message->id)->hasReactionFrom($actor, Reaction::Party));
    }
}
