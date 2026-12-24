<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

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

    public function __construct(private RecordAddressReader $addresses, private RecordTypeRegistry $records) {}

    /**
     * Whether the named tool can produce a search mark.
     */
    public function recognizes(string $tool): bool
    {
        return $tool === self::JOURNAL;
    }

    /**
     * What the tool searched for and the hits it returned; none when they are unavailable.
     *
     * @param  DriverRunToolCall  $call
     * @return Option<ChatSearchData>
     */
    public function read(DriverRunToolCall $call): Option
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

        $output = $call->printed->getOrElse('');
        $hits = json_decode($output, true);
        $place = $this->placeOf($input);

        return $this->journalSearch($words, $place, $hits);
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
            $shown = $this->records->findShownRecord($reference);

            $title = $shown->filter(static fn (object $one): bool => $one instanceof SearchableRecord)
                ->map(static fn (SearchableRecord $one): string => $one->searchHit()->title);

            return $title->map(static fn (string $name): string => __('chat.search_mark.record', ['record' => $name]))
                ->getOrCall(static fn (): string => __('chat.search_mark.record_unknown'));
        }

        foreach (Option::fromArraysValue($input, 'type')->filter(is_string(...)) as $type) {
            $name = Str::lower(Str::headline(Str::plural($type)));

            return __('chat.search_mark.type', ['type' => $name]);
        }

        return __('chat.search_mark.journal');
    }

    /**
     * The journal records returned by the tool, with their own addresses when available.
     *
     * @param  string  $words
     * @param  string  $place
     * @param  mixed  $rows
     * @return Option<ChatSearchData>
     */
    private function journalSearch(string $words, string $place, mixed $rows): Option
    {
        if (! is_array($rows) || ! array_is_list($rows)) {
            return new None();
        }

        $hits = [];

        foreach (array_slice($rows, 0, ChatSearchData::HIT_LIMIT) as $row) {
            $record = $row['record'] ?? '';
            $title = $row['title'] ?? $record;

            if (! is_string($record) || ! is_string($title) || Option::fromValue($title)->isEmpty()) {
                continue;
            }

            $href = Option::fromArraysValue($row, 'href')->filter(self::isLocalAddress(...));

            if ($href->isEmpty()) {
                $href = $this->addressOf($record);
            }

            $hits[] = ChatSearchHitData::from([
                'title' => $title,
                'href' => $href,
            ]);
        }

        $search = ChatSearchData::from([
            'words' => $words,
            'place' => $place,
            'count' => count($rows),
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
