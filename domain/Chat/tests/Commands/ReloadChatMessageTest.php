<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Inboxes\Models\Inbox;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\ReloadChatMessage\ReloadChatMessageCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A chat entry is shown again after what it shows changed: it is touched, so the open page reads it anew.
 */
#[TestsCommand(ReloadChatMessageCommand::class)]
final class ReloadChatMessageTest extends TestCase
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

    public function test_the_entry_is_touched_so_the_page_reads_it_again(): void
    {
        $source = $this->journal->postMessage('Planner', $this->chat, 'The build is green.');
        $command = CreateChatMessageCommand::of($this->chat->id, $source, ChatMessageType::Message);
        $entryId = $this->journal->run($command)->get()->id;
        $shownAt = ChatMessage::query()->withoutGlobalScopes()->findOrFail($entryId)->updated_at;

        $this->travel(5)->minutes();
        $this->journal->run(new ReloadChatMessageCommand($this->chat->id, $entryId));

        $reloadedAt = ChatMessage::query()->withoutGlobalScopes()->findOrFail($entryId)->updated_at;
        $this->assertTrue($reloadedAt->greaterThan($shownAt));
    }
}
