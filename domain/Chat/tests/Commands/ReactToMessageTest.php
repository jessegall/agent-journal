<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Messages\Models\Message;
use Domain\Chat\Commands\ReactToMessage\ReactToMessageCommand;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A member reacts to a message with one emoji, sent as a reply to it in its inbox; anything but one emoji is refused
 * and sends nothing.
 */
#[TestsCommand(ReactToMessageCommand::class)]
final class ReactToMessageTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['messages'];

    private Message $message;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner');
        $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner');

        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatOf('Owner', 'Planner');
        $this->message = $this->journal->postMessage(
            'Planner',
            $inbox,
            'The build is green.',
        );
    }

    public function test_a_reaction_is_one_emoji_sent_as_a_reply_to_the_message(): void
    {
        $replyId = $this->journal->run(new ReactToMessageCommand($this->message->inbox_id, $this->message->id, '👍'))->get()->id;

        $reply = Message::query()->findOrFail($replyId);

        $this->assertSame(['👍', $this->message->id], [$reply->body, $reply->target_message_id]);
    }

    public function test_the_owners_reaction_to_an_agents_message_is_unread_work_that_wakes_the_agent(): void
    {
        $chatId = $this->message->inbox_id;
        $planner = $this->journal->agentCalled('Planner');

        $this->journal->runAs('Owner', new ReactToMessageCommand($this->message->inbox_id, $this->message->id, '👍'));

        $this->assertSame(1, Message::query()->inInbox($chatId)->unreadBy($planner)->count());
    }

    public function test_anything_but_one_emoji_is_refused_and_sends_nothing(): void
    {
        foreach ([
            'ok',
            '👍👍',
            '',
        ] as $emoji) {
            $this->assertThrows(
                fn () => $this->journal->run(new ReactToMessageCommand($this->message->inbox_id, $this->message->id, $emoji)),
                ReactionRefused::class,
            );
        }

        $message = Message::query()->withoutGlobalScopes()->count();
        $this->assertSame(1, $message);
    }
}
