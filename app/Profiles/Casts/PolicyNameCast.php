<?php

declare(strict_types=1);

namespace App\Profiles\Casts;

use App\Access\Contracts\PolicyCatalogue;
use Illuminate\Container\Container;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\Uncastable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Reads a stored policy by its name, without the namespace, as the class registered under that name now: a grant
 * kept with a class path that has since moved reads by its last part, so moving a policy keeps every grant of it.
 */
final class PolicyNameCast implements Cast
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
        if (! is_string($value)) {
            return Uncastable::create();
        }

        $name = class_basename($value);

        return Container::getInstance()->make(PolicyCatalogue::class)->policyNamed($name);
    }
}
