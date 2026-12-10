<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Reflection\Reflector;

/**
 * Makes a state from its stored values and reads its values back to store them: the one way a state is built.
 */
final readonly class StateBuilder
{
    /**
     * @param  class-string<ActorState>  $class
     * @param  array<string, mixed>  $values
     */
    public function build(string $class, array $values): ActorState
    {
        $state = new $class();

        foreach (array_intersect_key($values, $this->valuesOf($state)) as $name => $value) {
            $state->{$name} = $value;
        }

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    public function valuesOf(ActorState $state): array
    {
        $values = [];

        foreach (Reflector::of($state)->properties() as $property) {
            if ($property->isPublic() && ! $property->isStatic()) {
                $values[$property->name()] = $property->readFrom($state);
            }
        }

        return $values;
    }
}
