<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Container\Container;

/**
 * Makes a state from its stored values, with what it reads through given by the container, and reads its values back
 * to store them: the one way a state is built.
 */
final readonly class StateBuilder
{
    private const string ACTOR_ID = 'actorId';

    public function __construct(private Container $container) {}

    /**
     * Builds the state of this class from its saved values.
     *
     * @param  class-string<ActorState>  $class
     * @param  array<string, mixed>  $values
     */
    public function build(string $class, array $values, string $actorId): ActorState
    {
        $state = $this->container->make($class);

        foreach (array_intersect_key($values, $this->valuesOf($state)) as $name => $value) {
            $state->{$name} = $value;
        }

        $state->actorId = $actorId;

        return $state;
    }

    /**
     * The public values of the state, by name.
     *
     * @return array<string, mixed>
     */
    public function valuesOf(ActorState $state): array
    {
        $values = [];

        foreach (Reflector::of($state)->properties() as $property) {
            if ($property->isPublic() && ! $property->isStatic() && $property->name() !== self::ACTOR_ID) {
                $values[$property->name()] = $property->readFrom($state);
            }
        }

        return $values;
    }
}
