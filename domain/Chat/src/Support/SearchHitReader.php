<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\MessageKeyFilter;
use App\Http\Data\PageActionData;
use App\Http\Support\RecordAddressReader;
use App\Http\Support\RecordNumberWriter;
use App\Http\Support\SafeMarkdown;
use App\Mcp\Dto\SearchToolHit;
use App\Mcp\Dto\SearchToolMatch;
use Domain\Chat\Data\ChatSearchHitData;
use Domain\Chat\Data\ChatSearchMessageData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Reads what a mark shows of the results of a journal search: each record with its messages, or the line that holds the
 * words.
 */
#[Scoped]
final readonly class SearchHitReader
{
    /**
     * The most characters kept of a title: that of a memory is its whole text.
     */
    private const int TITLE_LIMIT = 160;

    /**
     * How many characters stay on both sides of the words, so they stand in the first lines on a phone too.
     */
    private const int LINE_RADIUS = 70;

    public function __construct(private RecordAddressReader $addresses, private RecordNumberWriter $numbers) {}

    /**
     * The hits of the results that have a title.
     *
     * @param  string  $words
     * @param  list<SearchToolHit>  $results
     * @return list<ChatSearchHitData>
     */
    public function hitsOf(string $words, array $results): array
    {
        $texts = $this->textsIn($results);
        $hits = [];

        foreach ($results as $result) {
            foreach ($result->title->orElse($result->record) as $title) {
                $hits[] = $this->hitOf($result, $title, $words, $texts);
            }
        }

        return $hits;
    }

    /**
     * The hit of one result.
     *
     * @param  SearchToolHit  $result
     * @param  string  $title
     * @param  string  $words
     * @param  array<string, string>  $texts  each line as a user reads it, by the line itself
     * @return ChatSearchHitData
     */
    private function hitOf(SearchToolHit $result, string $title, string $words, array $texts): ChatSearchHitData
    {
        $href = $result->href->filter(self::isLocalAddress(...));
        $messages = [];

        foreach ($result->messageMatches() as $match) {
            $messages[] = self::messageOf($result, $match, self::excerptOf($texts[$match->line], $words));
        }

        return ChatSearchHitData::from([
            'title' => Str::limit($title, self::TITLE_LIMIT, '…'),
            'href' => $this->hrefOf($href, $result),
            'record' => $result->record,
            'line' => self::lineOf($result, $title, $words, $texts),
            'messageCount' => $result->messages,
            'messages' => $messages,
        ]);
    }

    /**
     * A message of the chat, which opens at its place there.
     *
     * @param  SearchToolHit  $chat
     * @param  SearchToolMatch  $match
     * @param  Option<string>  $line
     * @return ChatSearchMessageData
     */
    private static function messageOf(
        SearchToolHit $chat,
        SearchToolMatch $match,
        Option $line = new None(),
    ): ChatSearchMessageData {
        $address = [
            'inbox' => $chat->record->flatMap(RecordReference::findInText(...))->get()->id,
            'message' => $match->message->get(),
        ];

        return ChatSearchMessageData::from([
            'writer' => $match->from->get(),
            'at' => $match->at->get(),
            'line' => $line,
            'href' => route('chats.messages.show', $address, absolute: false),
        ]);
    }

    /**
     * The first line that holds the words; none when only the title does, or its messages.
     *
     * @param  SearchToolHit  $result
     * @param  string  $title
     * @param  string  $words
     * @param  array<string, string>  $texts
     * @return Option<string>
     */
    private static function lineOf(SearchToolHit $result, string $title, string $words, array $texts): Option
    {
        foreach ($result->matches as $match) {
            if ($match->message->isEmpty() && $match->line !== $title) {
                return self::excerptOf($texts[$match->line], $words);
            }
        }

        return new None();
    }

    /**
     * The text around the words; none for a line with an access key in it.
     *
     * @param  string  $line
     * @param  string  $words
     * @return Option<string>
     */
    private static function excerptOf(string $line, string $words): Option
    {
        if (! MessageKeyFilter::allows($line)) {
            return new None();
        }

        $options = [
            'radius' => self::LINE_RADIUS,
            'omission' => '…',
        ];

        return Option::fromValue(Str::excerpt($line, $words, $options))
            ->orElse(new Some(Str::limit($line, 2 * self::LINE_RADIUS, '…')));
    }

    /**
     * The lines of the results as a user reads them: without Markdown, and each record by its number.
     *
     * @param  list<SearchToolHit>  $results
     * @return array<string, string>
     */
    private function textsIn(array $results): array
    {
        $matches = array_merge(...array_column($results, 'matches'));
        $lines = array_values(array_unique(array_column($matches, 'line')));
        $numbered = $this->numbers->textsOf($lines);

        return array_combine($lines, array_map(SafeMarkdown::plainTextOf(...), $numbered));
    }

    /**
     * Whether the address is a path within the journal.
     */
    private static function isLocalAddress(string $address): bool
    {
        return preg_match('~^/(?!/)[^\x00-\x20\\\\]*$~D', $address) === 1;
    }

    /**
     * The address of a result that names only its record.
     *
     * @param  string  $record
     * @return Option<string>
     */
    private function addressOf(string $record): Option
    {
        return RecordReference::findInText($record)->flatMap($this->addresses->openActionOf(...))
            ->flatMap(static fn (PageActionData $action): Option => $action->href);
    }

    /**
     * Where the result is read.
     *
     * @param  Option<string>  $href
     * @param  SearchToolHit  $result
     * @return Option<string>
     */
    private function hrefOf(Option $href, SearchToolHit $result): Option
    {
        if ($href->isDefined()) {
            return $href;
        }

        return $result->record->flatMap($this->addressOf(...));
    }
}
