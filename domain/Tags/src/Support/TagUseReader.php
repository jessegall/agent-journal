<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tags\Dto\TagUse;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;

/**
 * Counts what a viewer finds with each tag, in one read.
 */
final readonly class TagUseReader
{
    /**
     * The use of each of the tags, by its id; a tag the viewer finds nothing with is left out.
     *
     * @param  list<string>  $tagIds
     * @param  Actor  $viewer
     * @return array<string, TagUse>
     */
    public function useOf(array $tagIds, Actor $viewer): array
    {
        $counts = TaggedRecord::queryUnder(Tag::query()->whereKey($tagIds))
            ->shownTo($viewer)
            ->toBase()
            ->select(['tag_id', 'record_type'])
            ->selectRaw('count(*) as total')
            ->groupBy('tag_id', 'record_type')
            ->get();

        $countsByTag = [];

        foreach ($counts as $count) {
            $countsByTag[$count->tag_id][$count->record_type] = (int) $count->total;
        }

        $uses = [];

        foreach ($countsByTag as $tagId => $countByType) {
            $uses[$tagId] = new TagUse($tagId, $countByType);
        }

        return $uses;
    }
}
