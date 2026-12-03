<?php

declare(strict_types=1);

namespace App\Profiles\Transformers;

use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Writes a policy as its name without the namespace, which survives the class moving to another folder.
 */
final class PolicyNameTransformer implements Transformer
{
    /**
     * @param  string  $value
     */
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): string
    {
        return class_basename($value);
    }
}
