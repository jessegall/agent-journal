<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Casts;

use App\Support\Values\Contracts\StringValue;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads a string column as its value object and stores the value's text, such as
 * 'profile_key' => StringValueCast::class.':'.ProfileKey::class.
 *
 * @implements CastsAttributes<StringValue, StringValue | string>
 */
final readonly class StringValueCast implements CastsAttributes
{
    /**
     * @param  class-string<StringValue>  $class
     */
    public function __construct(private string $class) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): StringValue|null
    {
        if (! is_string($value)) {
            return null;
        }

        return $this->class::fromString($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string|null
    {
        if (! $value instanceof StringValue && ! is_string($value)) {
            return null;
        }

        return (string) $value;
    }
}
