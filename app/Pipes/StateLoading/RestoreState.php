<?php

declare(strict_types=1);

namespace App\Pipes\StateLoading;

use App\Bus\Contracts\Pipe;
use App\Stacks\AgentState;
use App\Stacks\Exceptions\StateValuesRefused;
use App\Stacks\StateLoading\StateValues;
use App\Support\Reflector;
use App\Support\StateLoading\StateArguments;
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
    public function handle(StateArguments $arguments): AgentState
    {
        $class = $arguments->type->stateClass;
        $state = Reflector::of($class)->newInstanceWithoutConstructor();
        assert($state instanceof AgentState);

        foreach (StateValues::dataProperties($class) as $property) {
            if (! array_key_exists($property->name(), $arguments->propertyValues)) {
                // A value saved before the state kept it starts empty, as a new state's constructor starts it; one
                // with neither a saved value, a default nor an empty form is refused.
                StateValues::startEmpty($state, $property);

                if (! $property->isInitializedOn($state)) {
                    $type = $arguments->type;

                    throw StateValuesRefused::missing($type->key, $type->schemaVersion, $property->name());
                }

                continue;
            }

            try {
                $property->writeTo($state, $arguments->propertyValues[$property->name()]);
            } catch (TypeError $reason) {
                $type = $arguments->type;

                throw StateValuesRefused::mistyped($type->key, $type->schemaVersion, $property->name(), $reason);
            }
        }

        $container = Container::getInstance();

        foreach (StateValues::collaboratorProperties($class) as $property) {
            $property->writeTo($state, $container->make($property->type()->get()->className()));
        }

        return $state;
    }
}
