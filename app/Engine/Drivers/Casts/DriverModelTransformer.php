<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Contracts\DriverModel;
use Override;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Gives the name a model is stored under, for output.
 */
final readonly class DriverModelTransformer implements Transformer
{
    /**
     * The name of the model.
     */
    #[Override]
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): string
    {
        /**
         * @var DriverModel $value
         */
        return $value->key();
    }
}
