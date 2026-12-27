<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Entries;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\ChatSearchHitData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Entries\ShownSearchReader;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShownSearchReader::class)]
final class ShownSearchReaderTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_viewer_sees_the_messages_of_the_chats_they_may_read_and_no_count_of_others(): void
    {
        $other = $this->actor();
        $hiddenId = $this->openInbox('Secret', [$other])->id;
        $viewer = $this->actor();
        $chatId = $this->openInbox('Talk', [$viewer, $other])->id;

        $this->markSearch($chatId, [
            self::chatHit('Talk', $chatId, 2),
            self::chatHit('Secret', $hiddenId, 5),
        ]);

        $forViewer = $this->searchShownTo($viewer, $chatId);
        $forOther = $this->searchShownTo($other, $chatId);

        $this->assertSame(2, $forViewer->count);
        $this->assertSame(['Talk'], array_column($forViewer->hits, 'title'));
        $this->assertSame(7, $forOther->count);
        $this->assertSame(['Talk', 'Secret'], array_column($forOther->hits, 'title'));
    }

    public function test_a_search_kept_by_an_earlier_version_shows_as_it_was_kept(): void
    {
        $viewer = $this->actor();
        $chatId = $this->openInbox('Talk', [$viewer])->id;
        $hit = [
            'title' => 'Talk',
            'href' => '/chats/1',
        ];

        $this->markSearch($chatId, [$hit], count: 4);

        $shown = $this->searchShownTo($viewer, $chatId);

        $this->assertSame(4, $shown->count);
        $this->assertFalse($shown->isOfMessages);
        $this->assertSame([], $shown->hits[0]->messages);
    }

    /**
     * Puts a search with the hits in the chat.
     *
     * @param  string  $chatId
     * @param  list<array<string, mixed>>  $hits
     * @param  int  $count
     */
    private function markSearch(string $chatId, array $hits, int $count = 7): void
    {
        $create = CreateChatMarkData::new(ChatMarkType::Using, 'mcp__journal__search');
        $mark = $this->dispatch(new CreateChatMarkCommand($chatId, $create));

        $search = ChatSearchData::from([
            'words' => 'in focus',
            'place' => 'in chats',
            'count' => $count,
            'hits' => $hits,
        ]);

        $this->dispatch(new UpdateChatMarkCommand($mark->id, UpdateChatMarkData::new('Result', 'Found', $search)));
    }

    /**
     * A chat of which so many messages hold the words.
     *
     * @param  string  $label
     * @param  string  $chatId
     * @param  int  $messageCount
     * @return array<string, mixed>
     */
    private static function chatHit(string $label, string $chatId, int $messageCount): array
    {
        return ChatSearchHitData::from([
            'title' => $label,
            'href' => null,
            'record' => "inbox:{$chatId}",
            'messageCount' => $messageCount,
        ])->toArray();
    }

    /**
     * The one search in the chat, as far as the viewer may read it.
     */
    private function searchShownTo(Actor $viewer, string $chatId): ChatSearchData
    {
        $marks = ChatMark::query()->inInbox($chatId)->get();
        $searches = $this->domain(ShownSearchReader::class)->searchesOf($marks, $viewer->actorId());

        return $searches[$marks->sole()->id];
    }
}
