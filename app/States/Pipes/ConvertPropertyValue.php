<?php

declare(strict_types=1);

namespace App\States\Pipes;

use App\Bus\Contracts\Pipe;
use App\States\Exceptions\StateValuesRefused;
use App\States\StateLoading\StatePropertyAccess;
use App\States\Support\StateLoading\StateArgumentList;

/**
 * Casts the saved values of the state's data properties, written into it as it is restored.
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

            if (array_key_exists($name, $arguments->values)) {
                $given[$property->name()] = $arguments->castValue($name, $property->type()->get());
            }
        }

        return $arguments->withPropertyValues($given);
    }
}
