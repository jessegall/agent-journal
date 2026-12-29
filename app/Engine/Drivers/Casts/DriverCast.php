<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Turns the key a driver is stored under into its class and back, for a model column.
 *
 * @implements CastsAttributes<class-string<Driver>, class-string<Driver>>
 */
#[Scoped]
final readonly class DriverCast implements Castable, CastsAttributes
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * @param  array<int, mixed>  $arguments
     * @return self
     */
    #[Override]
    public static function castUsing(array $arguments): self
    {
        return Container::getInstance()->make(self::class);
    }

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array<string, mixed>  $attributes
     * @return class-string<Driver>
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $this->drivers->classOf((string) $value);
    }

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  class-string<Driver>  $value
     * @param  array<string, mixed>  $attributes
     * @return string
     */
    #[Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $value::key();
    }
}
