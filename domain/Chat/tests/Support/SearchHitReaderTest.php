<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Mcp\Dto\SearchToolHit;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\ChatSearchHitData;
use Domain\Chat\Support\SearchHitReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchHitReader::class)]
final class SearchHitReaderTest extends EngineTestCase
{
    use SeedsInbox;

    private const string AT = '2026-12-26T19:29:00+00:00';

    public function test_a_chat_shows_each_message_once_with_its_writer_time_words_and_address(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $hit = $this->hitOf([
            'record' => "inbox:{$chatId}",
            'title' => 'Talk',
            'messages' => 9,
            'matches' => [
                self::place('The **task** in focus.', 'message-2'),
                self::place('Another line in focus.', 'message-2'),
                self::place('What is in focus?', 'message-1'),
            ],
        ]);

        $address = route('chats.messages.show', ['inbox' => $chatId, 'message' => 'message-2'], absolute: false);
        $newest = $hit->messages[0];

        $this->assertSame(9, $hit->messageCount);
        $this->assertCount(2, $hit->messages);
        $this->assertSame('Ada', $newest->writer);
        $this->assertSame(self::AT, $newest->at);
        $this->assertSame('The task in focus.', $newest->line->get());
        $this->assertSame($address, $newest->href);
        $this->assertTrue($hit->line->isEmpty());
        $this->assertSame([9, true], self::totalOf([$hit]));
    }

    public function test_another_record_shows_the_line_that_holds_the_words_unless_that_is_its_name(): void
    {
        $brief = $this->hitOf([
            'record' => 'task:1',
            'title' => 'Fix the page',
            'matches' => [self::place('Nothing stands in focus.')],
        ]);
        $named = $this->hitOf([
            'record' => 'task:2',
            'title' => 'Work in focus',
            'matches' => [self::place('Work in focus')],
        ]);

        $this->assertSame('Nothing stands in focus.', $brief->line->get());
        $this->assertTrue($named->line->isEmpty());
        $this->assertSame([2, false], self::totalOf([$brief, $named]));
    }

    public function test_a_line_with_an_access_key_is_not_shown(): void
    {
        $line = 'In focus: ghp_'.Str::repeat('a1', 18);

        $hit = $this->hitOf([
            'record' => 'task:1',
            'title' => 'Fix the page',
            'matches' => [self::place($line)],
        ]);

        $this->assertTrue($hit->line->isEmpty());
    }

    /**
     * What the mark shows of the one result.
     *
     * @param  array<string, mixed>  $result
     * @return ChatSearchHitData
     */
    private function hitOf(array $result): ChatSearchHitData
    {
        return $this->domain(SearchHitReader::class)->hitsOf('in focus', [SearchToolHit::from($result)])[0];
    }

    /**
     * How much a search with the hits counts, and whether that is of messages.
     *
     * @param  list<ChatSearchHitData>  $hits
     * @return array{int, bool}
     */
    private static function totalOf(array $hits): array
    {
        $search = ChatSearchData::ofHits('in focus', 'in the journal', $hits);

        return [$search->count, $search->isOfMessages];
    }

    /**
     * A place as the search tool gives it, in the message when one is named.
     *
     * @param  string  $line
     * @param  string|null  $message
     * @return array<string, string>
     */
    private static function place(string $line, string|null $message = null): array
    {
        if ($message === null) {
            return ['line' => $line];
        }

        return [
            'line' => $line,
            'message' => $message,
            'from' => 'Ada',
            'at' => self::AT,
        ];
    }
}
