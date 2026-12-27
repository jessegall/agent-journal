<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use App\Engine\Domains\DomainModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Resource;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Skipped;

/**
 * Marks a Resource's property as the relation of its name: an Option of the related model's resource for one record,
 * or their resources for many, filled when the model was given with the relation loaded and empty when it was not.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class RelatedResourceOf implements InjectsPropertyValue
{
    /**
     * @param  class-string<DomainModel>  $model
     */
    public function __construct(public string $model) {}

    /**
     * {@inheritDoc}
     *
     * @param  DataProperty  $dataProperty
     * @param  mixed  $payload
     * @param  array<array-key, mixed>  $properties
     * @param  CreationContext<*>  $creationContext
     * @return mixed
     */
    #[Override]
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): mixed {
        $isGiven = array_key_exists($dataProperty->name, $properties);

        if (! $payload instanceof Model && $isGiven) {
            return Skipped::create();
        }

        if (! self::isLoadedRelation($payload, $dataProperty)) {
            return self::unloadedValueOf($dataProperty);
        }

        return self::resourcesOf($payload, $dataProperty);
    }

    /**
     * What the property holds for the loaded relation: the resource of one record, or the records of many.
     *
     * @param  Model  $model
     * @param  DataProperty  $property
     * @return Option<\Spatie\LaravelData\Resource>|Option<Collection<int, mixed>>|Collection<array-key, mixed>
     */
    private static function resourcesOf(Model $model, DataProperty $property): Option|Collection
    {
        $related = $model->getRelation($property->name);

        if ($related instanceof DomainModel) {
            return new Some(self::resourceBeside($model, $related));
        }

        if ($related instanceof Collection && $property->type->acceptsType(Option::class)) {
            $resources = $related->toBase()->map(self::resourceBeside($model, ?));

            return new Some($resources->values());
        }

        if ($related instanceof Collection) {
            return $related->values();
        }

        return self::emptyOf($property);
    }

    /**
     * The resource of a related record without its way back to the model, as the two would hold each other without end.
     */
    private static function resourceBeside(Model $model, DomainModel $related): Resource
    {
        $waysBack = array_filter($related->getRelations(), static fn (mixed $loaded): bool => $loaded === $model);

        if ($waysBack === []) {
            return $related->asResource();
        }

        return $related->withoutRelation(array_keys($waysBack))->asResource();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return true;
    }

    /**
     * Whether the payload is a model that holds the property's relation loaded.
     *
     * @param  mixed  $payload
     * @param  DataProperty  $property
     * @return bool
     *
     * @phpstan-assert-if-true Model $payload
     */
    private static function isLoadedRelation(mixed $payload, DataProperty $property): bool
    {
        return $payload instanceof Model && $payload->relationLoaded($property->name);
    }

    /**
     * What the property holds for a relation that was not loaded: left out when the property can say so, else empty.
     *
     * @param  DataProperty  $property
     * @return Skipped|Option<never>|Collection<int, never>
     */
    private static function unloadedValueOf(DataProperty $property): Skipped|Option|Collection
    {
        if ($property->type->isOptional) {
            return Skipped::create();
        }

        return self::emptyOf($property);
    }

    /**
     * The value of the property when there is no related record: none for one record, an empty collection for many.
     *
     * @param  DataProperty  $property
     * @return Option<never>|Collection<int, never>
     */
    private static function emptyOf(DataProperty $property): Option|Collection
    {
        if ($property->type->acceptsType(Option::class)) {
            return None::create();
        }

        return new Collection();
    }
}
