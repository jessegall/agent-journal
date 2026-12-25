<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tags\Data\TagListItemData;
use Domain\Tags\Dto\TagUse;
use Domain\Tags\Models\Tag;

/**
 * Makes the items of the list of tags, with what the viewer finds with each read together.
 */
final readonly class TagItemBuilder
{
    public function __construct(private TaggableTypeReader $types, private TagUseReader $uses) {}

    /**
     * The items of the tags, in their order.
     *
     * @param  list<Tag>  $tags
     * @param  Actor  $viewer
     * @return list<TagListItemData>
     */
    public function itemsOf(array $tags, Actor $viewer): array
    {
        $types = $this->types->all();
        $uses = $this->uses->useOf(array_column($tags, 'id'), $viewer);

        return array_map(
            static fn (Tag $tag): TagListItemData => TagListItemData::ofUse(
                $tag,
                $uses[$tag->id] ?? new TagUse($tag->id, []),
                $types,
            ),
            $tags,
        );
    }
}
