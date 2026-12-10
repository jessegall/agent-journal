<?php

declare(strict_types=1);

namespace App\Models\Support\Attributes;

use App\Models\Support\JournalModel;
use App\Models\Support\RelatedResource;
use Attribute;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Resource;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Skipped;

/**
 * Fills a resource's single relation from the model it is made of: the related model's own resource when the
 * relation of the property's name is loaded, an empty RelatedResource when it is not.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class RelatedResourceOf implements InjectsPropertyValue
{
    /**
     * @param  class-string<JournalModel>  $model
     */
    public function __construct(public string $model) {}

    /**
     * A resource made from values rather than a model keeps the RelatedResource it was given.
     *
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<\Spatie\LaravelData\Resource>  $creationContext
     * @return RelatedResource<\Spatie\LaravelData\Resource>|Skipped
     */
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): RelatedResource|Skipped {
        $isMadeFromModel = $payload instanceof JournalModel;

        if (! $isMadeFromModel) {
            return Skipped::create();
        }

        return self::relatedResourceOf($payload, $dataProperty->name);
    }

    /**
     * @return RelatedResource<\Spatie\LaravelData\Resource>
     */
    private static function relatedResourceOf(JournalModel $model, string $relation): RelatedResource
    {
        if (! $model->relationLoaded($relation)) {
            return new RelatedResource();
        }

        $related = $model->getRelation($relation);
        $isRecord = $related instanceof JournalModel;

        if (! $isRecord) {
            return new RelatedResource();
        }

        return RelatedResource::of($related->asResource());
    }

    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return true;
    }
}
