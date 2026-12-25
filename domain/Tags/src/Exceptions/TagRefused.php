<?php

declare(strict_types=1);

namespace Domain\Tags\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Tags\Dto\TaggableType;

/**
 * Thrown when a change of tags is refused.
 */
final class TagRefused extends DomainRefusal
{
    /**
     * The refusal for a record of a sort that takes no tags.
     *
     * @param  list<TaggableType>  $types  the sorts that do
     * @return self
     */
    public static function takesNone(array $types): self
    {
        $titles = array_map(static fn (TaggableType $type): string => $type->title(), $types);

        return new self('tag.takes_none', __('tags.refused.takes_none', ['types' => implode(', ', $titles)]));
    }

    /**
     * The refusal for a record that is gone, or that the actor may not see.
     */
    public static function recordGone(): self
    {
        return new self('tag.record_gone', __('tags.refused.record_gone'));
    }

    /**
     * The refusal for one more tag on a record that has the most there can be.
     */
    public static function full(int $limit): self
    {
        return new self('tag.full', __('tags.refused.full', ['limit' => $limit]));
    }

    /**
     * The refusal for a name without a letter or a digit.
     */
    public static function withoutWord(): self
    {
        return new self('tag.without_word', __('tags.refused.without_word'));
    }
}
