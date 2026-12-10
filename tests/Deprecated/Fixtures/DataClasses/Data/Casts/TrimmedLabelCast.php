<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataClasses\Data\Casts;

use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\Uncastable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * A Laravel Data cast in a Data folder's Casts folder: support, not a value, so the data class check leaves it out.
 */
final class TrimmedLabelCast implements Cast
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<Data>  $context
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        return is_string($value) ? trim($value) : Uncastable::create();
    }
}
