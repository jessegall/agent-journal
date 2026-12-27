<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Reads a stored model name as the name that model has today at the provider in the row's driver column, so a row from
 * before a newer driver follows it.
 *
 * @implements CastsAttributes<string, string>
 */
final readonly class CurrentModelNameCast implements CastsAttributes
{
    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  string  $value
     * @param  array<string, mixed>  $attributes
     * @return string
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): string
    {
        /**
         * @var AccountProvider $provider
         */
        $provider = $model->getAttribute('driver');

        return $provider->models()->currentNameOf($value);
    }

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  string  $value
     * @param  array<string, mixed>  $attributes
     * @return string
     */
    #[Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $value;
    }
}
