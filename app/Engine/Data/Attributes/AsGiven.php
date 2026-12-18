<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use Attribute;
use Override;
use Spatie\LaravelData\Attributes\GetsCast;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Keeps a property's value as it was given, such as a collection of records of several kinds that would otherwise be
 * made into the one value class its type names.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class AsGiven implements Cast, GetsCast
{
    /**
     * The attribute itself, which is the cast of the property.
     */
    #[Override]
    public function get(): Cast
    {
        return $this;
    }

    /**
     * The value as it was given.
     *
     * @param  DataProperty  $property
     * @param  mixed  $value
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     * @return mixed
     */
    #[Override]
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        return $value;
    }
}
