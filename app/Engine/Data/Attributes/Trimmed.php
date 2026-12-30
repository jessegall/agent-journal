<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use App\Casts\OptionCast;
use App\Engine\Options\Option;
use Attribute;
use Override;
use Spatie\LaravelData\Attributes\GetsCast;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Takes the blanks around a text away when the value class is made from what was given.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Trimmed implements Cast, GetsCast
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
     * The text without the blanks around it, in an Option for a property that holds one; any other value as it is.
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
        $trimmed = $this->trimmed($value);

        if ($property->type->acceptsType(Option::class)) {
            return new OptionCast()->cast($property, $trimmed, $properties, $context);
        }

        return $trimmed;
    }

    /**
     * The value without surrounding space when it is text.
     */
    private function trimmed(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return trim($value);
    }
}
