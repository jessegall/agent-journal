<?php

declare(strict_types=1);

namespace App\Data\Pipes;

use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;

final readonly class ReadModelComputedValue implements DataPipe
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<BaseData<mixed, mixed, array-key>>  $creationContext
     * @return array<string, mixed>
     */
    public function handle(mixed $payload, DataClass $class, array $properties, CreationContext $creationContext): array
    {
        if (! $payload instanceof Model) {
            return $properties;
        }

        foreach ($class->properties as $field) {
            if ($field->computed) {
                unset($properties[$field->name], $properties[$field->inputMappedName ?? $field->name]);
            }
        }

        return $properties;
    }
}
