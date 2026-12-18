<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ToggleMessageReaction\ToggleMessageReactionCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;

#[CommandTest(ToggleMessageReactionCommand::class)]
final class ToggleMessageReactionTest extends EngineTestCase
{
    public function test_a_reaction_is_added_and_a_second_one_takes_it_back(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $message = $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Hello']));
        $command = new ToggleMessageReactionCommand($chat->id, $message->id, MessageReactionData::from(Reaction::Party));

        $this->dispatch($command);
        $inbox = Inbox::query()->findOrFail($chat->id);

        $isGiven = $inbox->getMessage($message->id)->hasReactionFrom($actor, Reaction::Party);

        $this->dispatch($command);

        $this->assertTrue($isGiven);
        $this->assertFalse(Inbox::query()->findOrFail($chat->id)->getMessage($message->id)->hasReactionFrom($actor, Reaction::Party));
    }
}
