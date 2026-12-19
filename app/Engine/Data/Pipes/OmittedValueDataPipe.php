<?php

declare(strict_types=1);

namespace App\Engine\Data\Pipes;

use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Gives an empty list to each list and false to each switch a Data class was not handed, so such a property needs no
 * default. It runs after the values are checked, so a request or a tool that leaves out a required value is refused.
 */
final class OmittedValueDataPipe implements DataPipe
{
    /**
     * {@inheritDoc}
     *
     * @param  mixed  $payload
     * @param  DataClass  $class
     * @param  array<array-key, mixed>  $properties
     * @param  CreationContext<*>  $creationContext
     * @return array<array-key, mixed>
     */
    #[Override]
    public function handle(mixed $payload, DataClass $class, array $properties, CreationContext $creationContext): array
    {
        $omitted = $class->properties->diffKeys($properties);

        return [...$properties, ...$omitted->flatMap(self::emptyValueOf(...))];
    }

    /**
     * The value of the property when it is left out, by its name; none for one that is no list and no switch, or takes
     * anything else too.
     *
     * @param  DataProperty  $property
     * @return array<string, mixed>
     */
    private static function emptyValueOf(DataProperty $property): array
    {
        $types = array_keys($property->type->getAcceptedTypes());

        return match (true) {
            $property->type->isNullable || $property->computed => [],
            $types === ['bool'] => [$property->name => false],
            $types === ['array'] => [$property->name => []],
            $types === [Collection::class] => [$property->name => new Collection()],
            default => [],
        };
    }
}
