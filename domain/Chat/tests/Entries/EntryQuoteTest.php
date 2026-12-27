<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Entries;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Entries\EntryQuote;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(EntryQuote::class)]
final class EntryQuoteTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBookmarks;
    use SeedsInbox;

    public function test_a_card_of_a_record_gives_its_title_and_the_record_to_quote(): void
    {
        $agent = $this->agentActor();
        $chat = $this->openInbox('Garden', [$this->actor(), $agent]);

        $bookmark = $this->asActor($agent, function () use ($chat) {
            $bookmark = $this->bookmark('Stock list');
            $mark = CreateChatMarkData::ofRecord(RecordReference::to(Bookmark::class, $bookmark->id));

            $this->dispatch(new CreateChatMarkCommand($chat->id, $mark));

            return $bookmark;
        });

        [$quote] = $this->quotesIn($chat->id);

        $this->assertStringContainsString('Stock list', $quote);
        $this->assertStringEndsWith("bookmark:{$bookmark->id}", $quote);
    }

    public function test_a_talk_between_agents_gives_who_wrote_to_whom_the_message_and_its_first_words(): void
    {
        $agent = $this->agentActor();
        $other = $this->agentActor();
        $chat = $this->openInbox('Garden', [$this->actor(), $agent]);
        $talk = $this->openInbox('Between agents', [$agent, $other]);

        Queue::fake([ReplyToMessage::class]);

        $sent = $this->asActor($agent, function () use ($agent, $chat, $talk) {
            $this->workInRun($agent, $chat->id);

            return $this->domain(InboxesApi::class)->send($talk->id, "Count the **parts**.\nThen tell me.");
        });

        [$quote] = $this->quotesIn($chat->id);

        $this->assertStringContainsString("message:{$sent->id}\nCount the parts. Then tell me.", $quote);
        $this->assertStringContainsString($agent->name(), $quote);
    }

    /**
     * The words to quote of every card in the chat.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function quotesIn(string $chatId): array
    {
        return array_column($this->get("/chats/{$chatId}")->inertiaProps('entries.items'), 'quote');
    }
}
