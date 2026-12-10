<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * A nullable column read as an Option: None while it holds nothing. It takes an Option or a plain value when written.
 *
 * @implements CastsAttributes<Option<mixed>, Option<mixed>|mixed>
 */
final class OptionCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return Option<mixed>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): Option
    {
        return Option::fromValue($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value instanceof Option) {
            return $value->getOrElse(null);
        }

        return $value;
    }
}
