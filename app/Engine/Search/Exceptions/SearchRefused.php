<?php

declare(strict_types=1);

namespace App\Engine\Search\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a search looks in something that is not searched.
 */
final class SearchRefused extends DomainRefusal
{
    /**
     * The refusal for an attribute given without the type it belongs to.
     */
    public static function attributeWithoutType(string $attribute): self
    {
        return new self('search.attribute_without_type', __('core.search_refused.attribute_without_type', [
            'attribute' => $attribute,
        ]));
    }

    /**
     * The refusal for an attribute the type does not have, naming those it has.
     *
     * @param  string  $type
     * @param  string  $attribute
     * @param  list<string>  $offered
     * @return self
     */
    public static function unknownAttribute(string $type, string $attribute, array $offered): self
    {
        return new self('search.unknown_attribute', __('core.search_refused.unknown_attribute', [
            'type' => $type,
            'attribute' => $attribute,
            'offered' => implode(', ', $offered),
        ]));
    }

    /**
     * The refusal for words that are all too short to be looked for one by one.
     */
    public static function wordsTooShort(string $words): self
    {
        return new self('search.words_too_short', __('core.search_refused.words_too_short', ['words' => $words]));
    }

    /**
     * The refusal for a way of matching that there is none of, naming those there are.
     *
     * @param  string  $matching
     * @param  list<string>  $offered
     * @return self
     */
    public static function unknownMatching(string $matching, array $offered): self
    {
        return new self('search.unknown_matching', __('core.search_refused.unknown_matching', [
            'matching' => $matching,
            'offered' => implode(', ', $offered),
        ]));
    }

    /**
     * The refusal for a day or time that cannot be read.
     */
    public static function unreadableMoment(string $moment): self
    {
        return new self('search.unreadable_moment', __('core.search_refused.unreadable_moment', ['moment' => $moment]));
    }

    /**
     * The refusal for a type that is not searched, naming those that are.
     *
     * @param  string  $type
     * @param  list<string>  $offered
     * @return self
     */
    public static function unknownType(string $type, array $offered): self
    {
        return new self('search.unknown_type', __('core.search_refused.unknown_type', [
            'type' => $type,
            'offered' => implode(', ', $offered),
        ]));
    }
}
