<?php

declare(strict_types=1);

namespace App\States\Support\StateLoading;

use App\States\StateLoading\RegisteredStateType;
use App\States\StateLoading\StatePropertyAccess;
use App\Support\Reflection\DeclaredType;

/**
 * A state's saved values on their way to its constructor: the values as stored, those cast so far for its constructor,
 * by parameter name, and those cast for its other data properties, written after it is made.
 *
 * @deprecated
 */
final readonly class StateArgumentList
{
    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $propertyValues
     */
    public function __construct(
        public RegisteredStateType $type,
        public array $values,
        public array $propertyValues = [],
    ) {}

    /**
     * @param  array<string, mixed>  $values
     */
    public function withPropertyValues(array $values): self
    {
        return clone ($this, ['propertyValues' => $values]);
    }

    /**
     * The saved value of the name, cast to the type the state declares for it.
     */
    public function castValue(string $name, DeclaredType $declared): mixed
    {
        return StatePropertyAccess::cast($this->type, $name, $declared, $this->values[$name]);
    }
}
