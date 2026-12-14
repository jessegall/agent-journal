<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverModel;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Turns a stored model name into the model of the provider the row's driver runs, and back, for a model column.
 *
 * @implements CastsAttributes<DriverModel, DriverModel|string>
 */
final readonly class DriverModelCast implements CastsAttributes
{
    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  string  $value
     * @param  array<string, mixed>  $attributes
     * @return DriverModel
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): DriverModel
    {
        /**
         * @var class-string<Driver> $driver
         */
        $driver = $model->getAttribute('driver');
        $provider = $driver::provider();

        return new $provider()->modelOf($value);
    }

    /**
     * The name of the model; one given by its name is refused when the provider does not offer it.
     *
     * @param  Model  $model
     * @param  string  $key
     * @param  DriverModel|string  $value
     * @param  array<string, mixed>  $attributes
     * @return string
     */
    #[Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        if (is_string($value)) {
            return (string) $this->get($model, $key, $value, $attributes)->value;
        }

        return (string) $value->value;
    }
}
