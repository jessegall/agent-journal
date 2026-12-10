<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Casts;

use App\Deprecated\Support\Values\Contracts\StringValue;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\Uncastable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Reads the text of a string value, such as a profile key, as the value its property is typed as.
 *
 * @deprecated
 */
final class StringValueCast implements Cast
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
    ): StringValue|Uncastable {
        $class = $property->type->type->findAcceptedTypeForBaseType(StringValue::class);

        if ($this->hasInvalidStringValue($value, $class)) {
            return Uncastable::create();
        }

        /**
         * @var class-string<StringValue> $class
         */
        return $class::fromString($value);
    }

    /**
     * @phpstan-assert-if-false =string $value
     * @phpstan-assert-if-false !=null $class
     */
    private function hasInvalidStringValue(mixed $value, string|null $class = null): bool
    {
        return ! is_string($value) || $class === null;
    }
}
