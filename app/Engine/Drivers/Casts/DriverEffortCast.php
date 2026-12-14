<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Turns a stored effort name into the effort of the provider the row's driver runs, and back, for a model column.
 *
 * @implements CastsAttributes<DriverEffort, DriverEffort|string>
 */
final readonly class DriverEffortCast implements CastsAttributes
{
    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  string  $value
     * @param  array<string, mixed>  $attributes
     * @return DriverEffort
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): DriverEffort
    {
        /**
         * @var class-string<Driver> $driver
         */
        $driver = $model->getAttribute('driver');
        $provider = $driver::provider();

        return new $provider()->effortOf($value);
    }

    /**
     * The name of the effort; one given by its name is refused when the provider does not offer it.
     *
     * @param  Model  $model
     * @param  string  $key
     * @param  DriverEffort|string  $value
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
