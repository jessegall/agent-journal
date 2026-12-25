<?php

declare(strict_types=1);

namespace Domain\Tags\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;

/**
 * Reads what stands beside the list of tags: how much is tagged, and the tags that were used last.
 */
final readonly class TagLandingReader
{
    /**
     * How many tags stand under Used last.
     */
    private const int SHOWN_LIMIT = 5;

    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * How many tags there are, and how many records have one.
     */
    public function lineFor(Actor $viewer): string
    {
        $tagged = TaggedRecord::queryUnder(Tag::query())->shownTo($viewer);
        $tagCount = (clone $tagged)->distinct()->count('tag_id');
        $recordCount = $tagged->distinct()->count('record_id');

        return implode(' · ', [
            trans_choice('tags.landing.tags', $tagCount),
            trans_choice('tags.landing.records', $recordCount),
        ]);
    }

    /**
     * The tags that were put on a record last, each with that record.
     */
    public function usedLastBy(Actor $viewer): ReaderSectionData
    {
        $tags = Tag::query()->usedLastFirst($viewer)->limit(self::SHOWN_LIMIT)->get();
        $uses = TaggedRecord::queryUnder(Tag::query())->whereKey($tags->pluck('last_tagged_id'))->get()->keyBy('tag_id');
        $references = $uses->map->record()->values()->all();
        $names = [];

        foreach ($this->records->findRecords($references) as $record) {
            if ($record instanceof SearchableRecord) {
                $names[RecordReference::of($record)->toText()] = $record->searchHit()->title;
            }
        }

        $lines = [];

        foreach ($tags as $tag) {
            $use = $uses[$tag->id];
            $href = route('tags.show', $tag->id);

            foreach (Option::fromArraysValue($names, $use->record()->toText()) as $title) {
                $lines[] = ReaderLineData::linkingTo($tag->name, $title, $href)->at($use->created_at->toImmutable());
            }
        }

        return ReaderSectionData::from([
            'title' => __('tags.landing.used_last'),
            'lines' => $lines,
        ]);
    }
}
