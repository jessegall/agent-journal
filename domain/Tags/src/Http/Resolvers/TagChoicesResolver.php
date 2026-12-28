<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Tags\Data\TagChoiceData;
use Domain\Tags\Models\Tag;
use Override;

/**
 * Every tag with a record the viewer sees, the most used first.
 *
 * @implements PageResolver<list<TagChoiceData>>
 */
final readonly class TagChoicesResolver implements PageResolver
{
    public function __construct(private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $tags = Tag::query()->mostUsedFirst($this->current->actor())->inParts()->values()->all();

        return array_values(TagChoiceData::collect($tags));
    }
}
