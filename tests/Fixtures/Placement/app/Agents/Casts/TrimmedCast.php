<?php

declare(strict_types=1);

namespace App\Agents\Casts;

use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\Uncastable;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * A Laravel Data cast that Agents and Shell both use, kept in Agents: the placement check moves it to App\Data\Casts.
 */
final class TrimmedCast implements Cast
{
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        return is_string($value) ? trim($value) : Uncastable::create();
    }
}
