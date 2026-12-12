<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Contracts\Driver;
use Override;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Gives the key a driver class is stored under, for output.
 */
final readonly class DriverKeyTransformer implements Transformer
{
    /**
     * The key of the driver class.
     */
    #[Override]
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): string
    {
        /**
         * @var class-string<Driver> $value
         */
        return $value::key();
    }
}
