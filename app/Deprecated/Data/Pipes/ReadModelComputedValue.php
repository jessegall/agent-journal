<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Pipes;

use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataProperty;

/**
 * @deprecated
 */
final readonly class ReadModelComputedValue implements DataPipe
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<BaseData<mixed, mixed, array-key>>  $creationContext
     * @return array<string, mixed>
     */
    public function handle(mixed $payload, DataClass $class, array $properties, CreationContext $creationContext): array
    {
        if (! $this->isModel($payload)) {
            return $properties;
        }

        foreach ($class->properties as $field) {
            if ($this->isComputedProperty($field)) {
                unset($properties[$field->name], $properties[$field->inputMappedName ?? $field->name]);
            }
        }

        return $properties;
    }

    /** @phpstan-assert-if-true Model $payload */
    private function isModel(mixed $payload): bool
    {
        return $payload instanceof Model;
    }

    private function isComputedProperty(DataProperty $field): bool
    {
        return (bool) ($field->computed);
    }
}
