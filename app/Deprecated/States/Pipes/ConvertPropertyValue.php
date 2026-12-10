<?php

declare(strict_types=1);

namespace App\Deprecated\States\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\States\Exceptions\StateValuesRefused;
use App\Deprecated\States\StateLoading\StatePropertyAccess;
use App\Deprecated\States\Support\StateLoading\StateArgumentList;

/**
 * Casts the saved values of the state's data properties, written into it as it is restored.
 *
 * @deprecated
 */
final readonly class ConvertPropertyValue implements Pipe
{
    /**
     * @throws StateValuesRefused
     */
    public function handle(StateArgumentList $arguments): StateArgumentList
    {
        $given = [];

        foreach (StatePropertyAccess::dataProperties($arguments->type->stateClass) as $property) {
            $name = StatePropertyAccess::storedNameOf($property);

            if ($this->hasSuppliedProperty($name, $arguments)) {
                $given[$property->name()] = $arguments->castValue($name, $property->type()->get());
            }
        }

        return $arguments->withPropertyValues($given);
    }

    private function hasSuppliedProperty(
        string $name,
        StateArgumentList $arguments,
    ): bool {
        return array_key_exists($name, $arguments->values);
    }
}
