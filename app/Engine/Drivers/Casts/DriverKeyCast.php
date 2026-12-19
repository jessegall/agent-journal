<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Reflection\Reflector;
use Illuminate\Container\Container;
use Override;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Gives the driver class stored under the key an input names; a value that is a driver class stays as it is.
 */
final readonly class DriverKeyCast implements Cast
{
    /**
     * The driver class the value names.
     *
     * @param  DataProperty  $property
     * @param  mixed  $value
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     * @return class-string<Driver>
     */
    #[Override]
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): string
    {
        $name = (string) $value;

        if (Reflector::isStrictSubtype($name, Driver::class)) {
            return $name;
        }

        return Container::getInstance()->make(DriverRegistry::class)->classOf($name);
    }
}
