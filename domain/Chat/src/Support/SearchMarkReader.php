<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Help\HelpSearchSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\MessageKeyFilter;
use App\Mcp\Dto\SearchToolHit;
use Domain\Chat\Data\ChatSearchData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * The words, scope and hits of a journal search as they appear on its mark.
 */
#[Scoped]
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

    public function __construct(private SearchHitReader $hits, private RecordTypeRegistry $records) {}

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
        $placeRecord = self::recordOf($input)->map(static fn (RecordReference $record): string => $record->toText());

        return $output->flatMap(SearchToolHit::findAllIn(...))
            ->map($this->hits->hitsOf($words, ?))
            ->map(ChatSearchData::ofHits($words, $place, ?, $placeRecord));
    }

    /**
     * The record, type or whole journal the agent chose to search.
     *
     * @param  array<string, mixed>  $input
     * @return string
     */
    private function placeOf(array $input): string
    {
        foreach (self::recordOf($input) as $reference) {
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
     * The record the input names to look in.
     *
     * @param  array<string, mixed>  $input
     * @return Option<RecordReference>
     */
    private static function recordOf(array $input): Option
    {
        return Option::fromArraysValue($input, 'record')
            ->filter(is_string(...))
            ->flatMap(RecordReference::findInText(...));
    }
}
