<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Messages\Models\Message;
use Domain\Chat\Commands\UnpinMessage\UnpinMessageCommand;
use Domain\Chat\Support\Exceptions\MessageMissing;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A member takes away their own pin of a message and leaves another member's; a message outside the inbox is refused.
 */
#[TestsCommand(UnpinMessageCommand::class)]
final class UnpinMessageTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'messages',
        'message_pins',
        'shell_receipts',
    ];

    private string $chatId;

    private Message $message;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner');
        $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner');
        $this->chatId = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatOf('Owner', 'Planner')->id;

        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatOf('Owner', 'Planner');
        $this->message = $this->journal->postMessage(
            'Planner',
            $inbox,
            'Keep this.',
        );
    }

    public function test_a_member_takes_away_their_pin_and_leaves_the_others(): void
    {
        $chat = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatOf('Owner', 'Planner');

        $pins = $this->journal->fixtures(ChatFixtureBuilder::class)
            ->pin($chat, $this->message, 'Owner')
            ->pin($chat, $this->message, 'Planner');

        $this->journal->actAs('Owner')->run(new UnpinMessageCommand($this->chatId, $this->message->id));

        $pins->assertUnpinned($chat, $this->message, 'Owner')->assertPinned($chat, $this->message, 'Planner');
    }

    public function test_a_message_outside_the_inbox_is_refused(): void
    {
        $ownerInbox = $this->journal->inboxCalled('Owner');
        $elsewhere = $this->journal->postMessage('Owner', $ownerInbox, 'Mine.');

        $this->assertThrows(
            fn () => $this->journal->run(new UnpinMessageCommand($this->chatId, $elsewhere->id)),
            MessageMissing::class,
        );
    }
}
