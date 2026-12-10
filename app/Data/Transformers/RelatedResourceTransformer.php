<?php

declare(strict_types=1);

namespace App\Data\Transformers;

use App\Models\Support\RelatedResource;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Resource;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Writes a resource's single relation as the related resource it holds, and leaves an empty one out.
 *
 * @deprecated
 */
final class RelatedResourceTransformer implements Transformer
{
    /**
     * @param  RelatedResource<\Spatie\LaravelData\Resource>  $value
     * @return array<string, mixed>|Optional
     */
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): array|Optional
    {
        if ($value->doesNotExist()) {
            return Optional::create();
        }

        return $value->resolve()->transform($context);
    }
}
