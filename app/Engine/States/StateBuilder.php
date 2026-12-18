<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\States\Exceptions\StateRefused;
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
        $state = $this->buildWithoutActor($class, $values);

        $state->actorId = $actorId;

        return $state;
    }

    /**
     * Builds the state of this class from its saved values for no actor, only to ask it what it does.
     *
     * @param  class-string<ActorState>  $class
     * @param  array<string, mixed>  $values
     * @return ActorState
     */
    public function buildWithoutActor(string $class, array $values = []): ActorState
    {
        $state = $this->container->make($class);

        foreach ($this->valuePropertiesOf($state) as $property) {
            $name = $property->name();

            $value = $values[$name] ?? null;
            $isRequired = ! $property->hasDefault();

            if ($isRequired && ($value === null || (Option::fromText($value)->isEmpty() && $property->isPublicString()))) {
                throw StateRefused::missingValue($class, $name);
            }

            if (array_key_exists($name, $values)) {
                $property->writeTo($state, $value);
            }
        }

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

        foreach ($this->valuePropertiesOf($state) as $property) {
            $values[$property->name()] = $property->readFrom($state);
        }

        return $values;
    }

    /**
     * The public properties that hold the state's own values.
     *
     * @param  ActorState  $state
     * @return list<ReflectedProperty>
     */
    private function valuePropertiesOf(ActorState $state): array
    {
        $properties = [];

        foreach ($this->reflectors->make($state)->properties() as $property) {
            if ($property->isPublic() && ! $property->isStatic() && $property->name() !== self::ACTOR_ID) {
                $properties[] = $property;
            }
        }

        return $properties;
    }
}
