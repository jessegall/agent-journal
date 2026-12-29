<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Tags\Dto\TagUse;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;
use Illuminate\Container\Attributes\Scoped;

/**
 * Counts what a viewer finds with each tag, in one read.
 */
#[Scoped]
final readonly class TagUseReader
{
    /**
     * How many records of all sorts the viewer finds with the tag.
     */
    public function totalOf(string $tagId, Actor $viewer): int
    {
        return Option::fromArraysValue($this->useOf([$tagId], $viewer), $tagId)
            ->map(static fn (TagUse $use): int => $use->total())
            ->getOrElse(0);
    }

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
            ->countedByTagAndType()
            ->toBase()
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
