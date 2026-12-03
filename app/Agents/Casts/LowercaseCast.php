<?php

declare(strict_types=1);

namespace App\Agents\Casts;

use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\Uncastable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Reads a text in lower case, such as an id stored that way and given in any case.
 */
final class LowercaseCast implements Cast
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<Data>  $context
     */
    public function cast(
        DataProperty $property,
        mixed $value,
        array $properties,
        CreationContext $context,
    ): string|Uncastable {
        if (is_string($value)) {
            return strtolower($value);
        }

        return Uncastable::create();
    }
}
