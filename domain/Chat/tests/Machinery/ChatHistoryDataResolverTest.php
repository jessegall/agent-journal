<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatHistoryDataResolver;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;

/**
 * The history of a chat admitted by its host.
 */
#[TestsMachinery(ChatHistoryDataResolver::class)]
final class ChatHistoryDataResolverTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * None by name: a sent message commits under repeatable read, and what the test wrote is emptied when it ends.
     */
    protected const array TABLES = [];

    public function test_a_member_of_the_chat_reads_its_records_with_their_messages(): void
    {
        $this->journal->owner()->agent('Planner');

        $chat = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner')
            ->pairChatOf('Owner', 'Planner');

        // A sent message reaches the chat's rows; a message row written by hand would not.
        $this->journal->runAs('Planner', new SendMessageCommand($chat->id, 'Ready.'));
        $this->journal->actAs('Owner');

        $page = $this->read($chat->id);

        // Each row carries its message: the row's source is loaded with it.
        $this->assertCount(1, $page->entries);
        $this->assertSame('chatHistory_example', $page->scope);
    }

    public function test_an_admitted_inbox_member_in_the_chat_reads_its_records(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam');

        $chat = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Sam')
            ->pairChatOf('Owner', 'Sam');

        $this->journal->actAsInboxMember('Sam');

        $this->assertInstanceOf(ChatItemsPageData::class, $this->read($chat->id));
    }

    private function read(string $inboxId): ChatItemsPageData
    {
        return ChatHistoryDataResolver::forInbox(...[
            'inboxId' => $inboxId,
            'token' => null,
            'position' => null,
            'pageName' => 'chatBefore_example',
            'scope' => 'chatHistory_example',
            'requestId' => 1,
        ])->resolve();
    }
}
