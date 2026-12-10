<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Enums;

/**
 * How a selection of attributes matches an attribute class: by that exact class, or by it or anything that extends or
 * implements it, as PHP's ReflectionAttribute::IS_INSTANCEOF does.
 */
enum AttributeMatch: string
{
    case Exact = 'exact';
    case Implementing = 'implementing';

    /**
     * Whether an attribute class name is selected for the type in this way.
     */
    public function selects(string $attribute, string $type): bool
    {
        $typeName = ltrim($type, '\\');

        return match ($this) {
            self::Exact => strcasecmp($attribute, $typeName) === 0,
            self::Implementing => is_a($attribute, $type, true),
        };
    }
}
