<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A record with an author shows in a chat as a message of its type, kept with the record it shows; a source type the
 * journal does not know and a record without an author are refused and show nothing.
 */
#[TestsCommand(CreateChatMessageCommand::class)]
final class CreateChatMessageTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'messages',
        'chat_messages',
    ];

    private Inbox $chat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner');
        $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner');
        $this->chat = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatOf('Owner', 'Planner');
    }

    public function test_an_authored_record_shows_in_the_chat_as_a_message_of_its_type(): void
    {
        $source = $this->journal->postMessage('Planner', $this->chat, 'The build is green.');

        $command = CreateChatMessageCommand::of($this->chat->id, $source, ChatMessageType::Message);

        $this->assertEquals(RecordIdentity::of($source), $command->source);
        $chatMessageId = $this->journal->run($command)->get()->id;

        $chatMessage = ChatMessage::query()->withoutGlobalScopes()->findOrFail($chatMessageId);

        $this->assertSame(
            [$this->chat->id, $source->getMorphClass(), $source->id, ChatMessageType::Message],
            [$chatMessage->inbox_id, $chatMessage->source_type, $chatMessage->source_id, $chatMessage->type],
        );
    }
}
