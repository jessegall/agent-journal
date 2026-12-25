<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Help\HelpSearchSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\MessageKeyFilter;
use App\Http\Data\PageActionData;
use App\Http\Support\RecordAddressReader;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\ChatSearchHitData;
use Illuminate\Support\Str;

/**
 * The words, scope and hits of a journal search as they appear on its mark.
 */
final readonly class SearchMarkReader
{
    /**
     * The journal tool that gives search marks.
     */
    private const string JOURNAL = 'mcp__journal__search';

    /**
     * The type of the messages in a chat, which a user knows as chats.
     */
    private const string CHATS = 'inbox';

    /**
     * The most characters kept of a title: that of a memory is its whole text.
     */
    private const int TITLE_LIMIT = 160;

    public function __construct(private RecordAddressReader $addresses, private RecordTypeRegistry $records) {}

    /**
     * Whether the named tool can produce a search mark.
     */
    public function recognizes(string $tool): bool
    {
        return $tool === self::JOURNAL;
    }

    /**
     * What the tool searched for and the hits in the text it returned; none when they are unavailable.
     *
     * @param  DriverRunToolCall  $call
     * @param  Option<string>  $output  none for a tool that printed nothing
     * @return Option<ChatSearchData>
     */
    public function read(DriverRunToolCall $call, Option $output): Option
    {
        $input = json_decode($call->input, true);
        $words = $input['words'] ?? '';

        if (
            $call->hasFailed
            || ! is_string($words)
            || Option::fromValue(trim($words))->isEmpty()
            || ! MessageKeyFilter::allows($words)
        ) {
            return new None();
        }

        $place = $this->placeOf($input);

        return $output->flatMap(fn (string $json): Option => $this->journalSearch(
            $words,
            $place,
            json_decode($json, true),
        ));
    }

    /**
     * The record, type or whole journal the agent chose to search.
     *
     * @param  array<string, mixed>  $input
     * @return string
     */
    private function placeOf(array $input): string
    {
        $record = Option::fromArraysValue($input, 'record')
            ->filter(is_string(...))
            ->flatMap(RecordReference::findInText(...));

        foreach ($record as $reference) {
            foreach ($this->records->findShownRecord($reference) as $shown) {
                if ($shown instanceof SearchableRecord) {
                    return __('chat.search_mark.record', ['record' => $shown->searchHit()->title]);
                }
            }

            return __('chat.search_mark.record_unknown');
        }

        foreach (Option::fromArraysValue($input, 'type')->filter(is_string(...)) as $type) {
            return match ($type) {
                HelpSearchSource::TYPE => __('chat.search_mark.help'),
                self::CHATS => __('chat.search_mark.chats'),
                default => __('chat.search_mark.type', ['type' => Str::lower(Str::headline(Str::plural($type)))]),
            };
        }

        return __('chat.search_mark.journal');
    }

    /**
     * The journal records returned by the tool, with their own addresses when available.
     *
     * @param  string  $words
     * @param  string  $place
     * @param  mixed  $results
     * @return Option<ChatSearchData>
     */
    private function journalSearch(string $words, string $place, mixed $results): Option
    {
        if (! is_array($results) || ! array_is_list($results)) {
            return new None();
        }

        $hits = [];

        foreach (array_filter($results, is_array(?)) as $result) {
            $record = $result['record'] ?? '';
            $title = $result['title'] ?? $record;

            if (! is_string($record) || ! is_string($title) || Option::fromValue($title)->isEmpty()) {
                continue;
            }

            $href = Option::fromValue($result['href'] ?? null)->filter(self::isLocalAddress(...));

            if ($href->isEmpty()) {
                $href = $this->addressOf($record);
            }

            $hits[] = ChatSearchHitData::from([
                'title' => Str::limit($title, self::TITLE_LIMIT, '…'),
                'href' => $href,
            ]);
        }

        $search = ChatSearchData::from([
            'words' => $words,
            'place' => $place,
            'count' => count($results),
            'hits' => $hits,
        ]);

        return new Some($search);
    }

    /**
     * Whether the address is a path within the journal.
     */
    private static function isLocalAddress(mixed $value): bool
    {
        return is_string($value) && preg_match('~^/(?!/)[^\x00-\x20\\\\]*$~D', $value) === 1;
    }

    /**
     * The address of a hit from a version that only returned the record.
     *
     * @param  string  $record
     * @return Option<string>
     */
    private function addressOf(string $record): Option
    {
        return RecordReference::findInText($record)->flatMap($this->addresses->openActionOf(...))
            ->flatMap(static fn (PageActionData $action): Option => $action->href);
    }
}
