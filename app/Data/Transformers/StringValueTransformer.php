<?php

declare(strict_types=1);

namespace App\Data\Transformers;

use App\Support\Values\Contracts\StringValue;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Writes a string value, such as a profile key, as the text it travels as.
 *
 * @deprecated
 */
final class StringValueTransformer implements Transformer
{
    /**
     * @param  StringValue  $value
     */
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): string
    {
        return (string) $value;
    }
}
