<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures;

use App\Resolvers\Inboxes\InboxResolver;
use App\Inboxes\Models\InboxMember;
use Domain\Chat\Commands\UnpinMessage\UnpinMessageCommand;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRecords;

/**
 * A chat of two actors arranged through the journal is the one their members reach, with both attached, and pins
 * belong to one member: taking away one's own pin leaves another member's, and the message stays in its inbox.
 */
final class ChatFixturesTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_a_pair_chat_is_the_one_its_members_reach_with_both_attached(): void
    {
        $this->journal->owner()->agent('Planner');
        $chats = $this->journal->fixtures(ChatFixtureBuilder::class);

        $chat = $chats->pairChat($this->journal->actorCalled('Owner'), $this->journal->actorCalled('Planner'));

        $this->assertSame($chat->id, $chats->pairChatOf('Owner', 'Planner')->id);

        $this->assertTrue(InboxResolver::one($chat->id)->resolve()->hasActiveMember($this->journal->actorCalled('Owner')));
        $this->assertTrue(InboxResolver::one($chat->id)->resolve()->hasActiveMember($this->journal->actorCalled('Planner')));
    }

    public function test_a_member_takes_away_only_their_pin_and_the_message_stays(): void
    {
        $this->journal->owner()->agent('Planner');

        $chat = $this->journal->fixtures(
            ChatFixtureBuilder::class,
        )->pairChatBetween('Owner', 'Planner')->pairChatOf('Owner', 'Planner');

        $message = $this->journal->postMessage('Planner', $chat, 'Keep this.');

        $pins = $this->journal->fixtures(ChatFixtureBuilder::class)
            ->pin($chat, $message, 'Owner')
            ->pin($chat, $message, 'Planner');

        $this->journal->runAs('Owner', new UnpinMessageCommand($chat->id, $message->id));

        $pins->assertUnpinned($chat, $message, 'Owner')->assertPinned($chat, $message, 'Planner');
        $this->assertNull($pins->pinOf($chat, $message, 'Owner'));
        $this->assertSame($message->id, $pins->pinOf($chat, $message, 'Planner')?->message_id);
        $this->journal->assertMessageSent($chat, 'Planner', 'Keep this.');
    }
}
