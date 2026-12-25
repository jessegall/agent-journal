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
        $rows = TaggedRecord::queryUnder(Tag::query()->whereKey($tagIds))
            ->shownTo($viewer)
            ->toBase()
            ->select(['tag_id', 'record_type'])
            ->selectRaw('count(*) as total')
            ->groupBy('tag_id', 'record_type')
            ->get();

        return $rows
            ->groupBy('tag_id')
            ->map(static fn ($counts, string $tagId): TagUse => new TagUse(
                $tagId,
                $counts->pluck('total', 'record_type')->map(static fn (mixed $total): int => (int) $total)->all(),
            ))
            ->all();
    }
}
