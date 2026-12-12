<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * A value that may not be there yet, held as an Option: None while there is nothing. On a model it reads a nullable
 * column and writes an Option or a plain value; on a Data property it builds the Option and sends out its value, or null
 * for None.
 *
 * @implements CastsAttributes<Option<mixed>, Option<mixed>|mixed>
 */
final class OptionCast implements Cast, CastsAttributes, Transformer
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return Option<mixed>
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): Option
    {
        return Option::fromValue($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return mixed
     */
    #[Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return self::plainValueOf($value);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     * @return Option<mixed>
     */
    #[Override]
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): Option
    {
        if ($value instanceof Option) {
            return $value;
        }

        return Option::fromValue($value);
    }

    /**
     * Gives the plain value of an Option for output.
     */
    #[Override]
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): mixed
    {
        return self::plainValueOf($value);
    }

    /**
     * The value an Option holds, or null for None; any other value as it is.
     */
    private static function plainValueOf(mixed $value): mixed
    {
        if ($value instanceof Option) {
            return $value->getOrElse(null);
        }

        return $value;
    }
}
