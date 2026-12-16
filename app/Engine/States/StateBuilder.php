<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Contracts\Container\Container;

/**
 * Builds a state from its stored values, with its dependencies given by the container, and reads its values back for
 * storing: the one way a state is built.
 */
final readonly class StateBuilder
{
    /**
     * The actor id.
     */
    private const string ACTOR_ID = 'actorId';

    public function __construct(private Container $container, private ReflectorFactory $reflectors) {}

    /**
     * Builds the state of this class from its saved values.
     *
     * @param  class-string<ActorState>  $class
     * @param  array<string, mixed>  $values
     * @param  string  $actorId
     * @return ActorState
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
     * @param  ActorState  $state
     * @return array<string, mixed>
     */
    public function valuesOf(ActorState $state): array
    {
        $values = [];

        foreach ($this->reflectors->make($state)->properties() as $property) {
            $isValue = $property->isPublic() && ! $property->isStatic() && $property->name() !== self::ACTOR_ID;

            if ($isValue) {
                $values[$property->name()] = $property->readFrom($state);
            }
        }

        return $values;
    }
}
