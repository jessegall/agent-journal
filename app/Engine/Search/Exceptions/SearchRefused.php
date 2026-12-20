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
