<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The cast of a column that holds something the provider of the row's driver offers, by its name.
 *
 * @template TOption of DriverModel|DriverEffort
 *
 * @implements CastsAttributes<TOption, TOption|string>
 */
abstract readonly class DriverOptionCast implements CastsAttributes
{
    /**
     * What the provider offers under the name.
     *
     * @param  AccountProvider  $provider
     * @param  string  $name
     * @return TOption
     */
    abstract protected function optionOf(AccountProvider $provider, string $name): DriverModel|DriverEffort;

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  string  $value
     * @param  array<string, mixed>  $attributes
     * @return TOption
     */
    #[Override]
    final public function get(Model $model, string $key, mixed $value, array $attributes): DriverModel|DriverEffort
    {
        /**
         * @var class-string<Driver> $driver
         */
        $driver = $model->getAttribute('driver');
        $provider = $driver::provider();

        return $this->optionOf(new $provider(), $value);
    }

    /**
     * The name of the option; one given by its name is refused when the provider does not offer it.
     *
     * @param  Model  $model
     * @param  string  $key
     * @param  TOption|string  $value
     * @param  array<string, mixed>  $attributes
     * @return string
     */
    #[Override]
    final public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        if (is_string($value)) {
            return $this->get($model, $key, $value, $attributes)->key();
        }

        return $value->key();
    }
}
