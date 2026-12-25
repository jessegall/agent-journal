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
     * The refusal for a new name that is another form of the name of a tag, with how many records that one has.
     */
    public static function closeTo(string $name, int $count): self
    {
        $values = [
            'name' => $name,
            'count' => $count,
        ];

        return new self(
            'tag.close_to',
            trans_choice('tags.refused.close_to', $count, $values),
            nextStep: __('tags.prompts.refused.close_to'),
        );
    }

    /**
     * The refusal for a name that is no tag, or none the actor finds.
     */
    public static function unknown(string $name): self
    {
        return new self(
            'tag.unknown',
            __('tags.refused.unknown', ['name' => $name]),
            nextStep: __('tags.prompts.refused.unknown'),
        );
    }

    /**
     * The refusal for a name that is no tag, with the tags whose names look like it when there are any.
     *
     * @param  string  $name
     * @param  list<string>  $alike
     * @return self
     */
    public static function unknownBeside(string $name, array $alike): self
    {
        if ($alike === []) {
            return self::unknown($name);
        }

        return new self(
            'tag.unknown',
            __('tags.refused.unknown', ['name' => $name]),
            nextStep: __('tags.prompts.refused.alike', ['names' => implode(', ', $alike)]),
        );
    }

    /**
     * The refusal for a new name that is that of another tag.
     */
    public static function taken(string $name): self
    {
        return new self('tag.taken', __('tags.refused.taken', ['name' => $name]));
    }

    /**
     * The refusal for a tag that is gone.
     */
    public static function gone(): self
    {
        return new self('tag.gone', __('tags.refused.gone'));
    }

    /**
     * The refusal for a name without a letter or a digit.
     */
    public static function withoutWord(): self
    {
        return new self('tag.without_word', __('tags.refused.without_word'));
    }
}
