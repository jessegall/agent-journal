<?php

declare(strict_types=1);

namespace App\States\Pipes;

use App\Bus\Contracts\Pipe;
use App\States\AgentState;
use App\States\Exceptions\StateValuesRefused;
use App\States\StateLoading\StatePropertyAccess;
use App\States\Support\StateLoading\StateArgumentList;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Illuminate\Container\Container;
use TypeError;

/**
 * Restores a saved state without its constructor, which only a new state's start payload runs: it writes the state's
 * saved values into it and gives each collaborator property its value from the container of the request in hand,
 * asked at each call, as the runner keeps this pipe for the worker's life.
 */
final readonly class RestoreState implements Pipe
{
    /**
     * @throws StateValuesRefused when a saved value is not of its declared type
     */
    public function handle(StateArgumentList $arguments): AgentState
    {
        $class = $arguments->type->stateClass;
        $state = Reflector::of($class)->newInstanceWithoutConstructor();

        foreach (StatePropertyAccess::dataProperties($class) as $property) {
            $this->restoreProperty($state, $arguments, $property);
        }

        $container = Container::getInstance();

        foreach (StatePropertyAccess::collaboratorProperties($class) as $property) {
            $property->writeTo($state, $container->make($property->type()->get()->className()));
        }

        return $state;
    }

    private function restoreProperty(
        AgentState $state,
        StateArgumentList $arguments,
        ReflectedProperty $property,
    ): void {
        if (! $this->hasStoredProperty($property, $arguments)) {
            // A value saved before the state kept it starts empty, as a new state's constructor starts it; one
            // with neither a saved value, a default nor an empty form is refused.
            StatePropertyAccess::startEmpty($state, $property);

            if (! $property->isInitializedOn($state)) {
                $type = $arguments->type;

                throw StateValuesRefused::missing($type->key, $type->schemaVersion, $property->name());
            }

            return;
        }

        try {
            $property->writeTo($state, $arguments->propertyValues[$property->name()]);
        } catch (TypeError $reason) {
            $type = $arguments->type;

            throw StateValuesRefused::mistyped($type->key, $type->schemaVersion, $property->name(), $reason);
        }
    }

    private function hasStoredProperty(
        \App\Support\Reflection\ReflectedProperty $property,
        \App\States\Support\StateLoading\StateArgumentList $arguments,
    ): bool
    {
        return array_key_exists($property->name(), $arguments->propertyValues);
    }
}
