<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Casts;

use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\Uncastable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Reads a text in lower case, such as an id stored that way and given in any case.
 *
 * @deprecated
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
        if ($this->isValueText($value)) {
            return strtolower($value);
        }

        return Uncastable::create();
    }

    /** @phpstan-assert-if-true string $value */
    private function isValueText(mixed $value): bool
    {
        return is_string($value);
    }
}
