<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Dto\SearchCount;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of a search, where it looked, how much it found and the records that hold the words.
 */
#[TypeScript]
final class ChatSearchData extends JournalData
{
    /**
     * @param  string  $words
     * @param  string  $place
     * @param  int  $count
     * @param  list<ChatSearchHitData>  $hits  everything it found
     * @param  bool  $isOfMessages  whether the count is of messages of chats
     * @param  Option<string>  $placeRecord  the type and id of the record it looked in; none for a wider search
     */
    public function __construct(
        public readonly string $words,
        public readonly string $place,
        public readonly int $count,
        #[DataCollectionOf(ChatSearchHitData::class)]
        public readonly array $hits,
        public readonly bool $isOfMessages = false,
        public readonly Option $placeRecord = new None(),
    ) {}

    /**
     * The search with the records it found, counted by their messages.
     *
     * @param  string  $words
     * @param  string  $place
     * @param  list<ChatSearchHitData>  $hits
     * @param  Option<string>  $placeRecord
     * @return self
     */
    public static function ofHits(string $words, string $place, array $hits, Option $placeRecord = new None()): self
    {
        $count = SearchCount::of(array_column($hits, 'messageCount'));

        return self::from([
            'words' => $words,
            'place' => $place,
            'count' => $count->total,
            'hits' => $hits,
            'isOfMessages' => $count->isOfMessages,
            'placeRecord' => $placeRecord,
        ]);
    }

    /**
     * The records it found and the one it looked in, without those an earlier version kept.
     *
     * @return list<RecordReference>
     */
    public function references(): array
    {
        $references = [...$this->placeRecord->flatMap(RecordReference::findInText(...))];

        foreach ($this->hits as $hit) {
            array_push($references, ...$hit->reference());
        }

        return $references;
    }

    /**
     * The same search without the hits of these records, counted again, and without the name of the one it looked in
     * when that is one of them.
     *
     * @param  list<RecordReference>  $hidden
     * @return self
     */
    public function without(array $hidden): self
    {
        $hiddenTexts = array_map(static fn (RecordReference $record): string => $record->toText(), $hidden);
        $shown = array_values(array_filter($this->hits, self::isShown(?, $hiddenTexts)));
        $isPlaceHidden = array_intersect([...$this->placeRecord], $hiddenTexts) !== [];

        if (count($shown) === count($this->hits) && ! $isPlaceHidden) {
            return $this;
        }

        $place = $isPlaceHidden ? __('chat.search_mark.record_unknown') : $this->place;

        return self::ofHits($this->words, $place, $shown, $this->placeRecord);
    }

    /**
     * Whether the record of the hit is none of the hidden ones.
     *
     * @param  ChatSearchHitData  $hit
     * @param  list<string>  $hiddenTexts
     * @return bool
     */
    private static function isShown(ChatSearchHitData $hit, array $hiddenTexts): bool
    {
        foreach ($hit->reference() as $record) {
            return ! in_array($record->toText(), $hiddenTexts, true);
        }

        return true;
    }
}
