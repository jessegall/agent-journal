<?php

declare(strict_types=1);

namespace App\Engine\Data\Pipes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;

/**
 * Gives None to each Option property a value class is handed null for or not handed at all, so an Option property needs
 * no default.
 */
final class NullOptionDataPipe implements DataPipe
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
        foreach ($class->properties as $name => $property) {
            $isMissing = ! isset($properties[$name]);

            if ($isMissing && ! $property->type->isNullable && $property->type->acceptsType(Option::class)) {
                $properties[$name] = None::create();
            }
        }

        return $properties;
    }
}
