<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Attributes\Counted;
use App\Engine\States\Exceptions\StateRefused;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Builds a state from its stored values, with its dependencies given by the container, and reads its values back for
 * storing: the one way a state is built.
 */
final class StateBuilder implements Contracts\StateBuilder
{
    private const string ACTOR_ID = 'actorId';

    /**
     * The value properties of each state class, found once per worker as a class never changes while it runs.
     *
     * @var array<class-string, list<ReflectedProperty>>
     */
    private static array $valueProperties = [];

    public function __construct(
        private readonly Container $container,
        private readonly ReflectorFactory $reflectors,
        private readonly PreparedStates $prepared,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function build(string $class, array $values, string $actorId): ActorState
    {
        $state = $this->buildWithoutActor($class, $values);

        $state->actorId = $actorId;

        return $state;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildWithoutActor(string $class, array $values = []): ActorState
    {
        $state = $this->withoutValues($class);

        foreach ($this->valuePropertiesOf($state) as $property) {
            self::fill($state, $property, $values);
        }

        return $state;
    }

    /**
     * A state of the class that holds no values yet: one prepared before the lock, or a new one.
     *
     * @template TState of ActorState
     *
     * @param  class-string<TState>  $class
     * @return TState
     */
    private function withoutValues(string $class): ActorState
    {
        foreach ($this->prepared->take($class) as $prepared) {
            return $prepared;
        }

        return $this->container->make($class);
    }

    /**
     * Writes the saved value of the property to the state, or leaves its default when none was saved.
     *
     * @param  ActorState  $state
     * @param  ReflectedProperty  $property
     * @param  array<string, mixed>  $values
     *
     * @throws StateRefused when the property has no default and no value was saved
     */
    private static function fill(ActorState $state, ReflectedProperty $property, array $values): void
    {
        $name = $property->name();
        $value = $values[$name] ?? null;
        $text = Option::ensure($value);

        if (self::holdsOption($property)) {
            $property->writeTo($state, $text);

            return;
        }

        $isBlank = $text->isEmpty() && $property->isPublicString();
        $isMissing = $value === null || $isBlank;

        if ($isMissing && ! $property->hasDefault()) {
            throw StateRefused::missingValue($state::class, $name);
        }

        if (array_key_exists($name, $values)) {
            $property->writeTo($state, $value);
        }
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
            $values[$property->name()] = self::storedValueOf($state, $property);
        }

        return $values;
    }

    /**
     * The names of the numbers the state only counts.
     *
     * @param  ActorState  $state
     * @return list<string>
     */
    public function countsOf(ActorState $state): array
    {
        $counts = array_filter(
            $this->valuePropertiesOf($state),
            static fn (ReflectedProperty $property): bool => $property->hasAttribute(Counted::class),
        );

        return array_values(array_map(static fn (ReflectedProperty $property): string => $property->name(), $counts));
    }

    /**
     * The value of the property as it is stored: an Option as its value, or null for none or one never set.
     */
    private static function storedValueOf(ActorState $state, ReflectedProperty $property): mixed
    {
        if (self::holdsOption($property)) {
            return self::optionIn($state, $property)->getOrElse(null);
        }

        return $property->readFrom($state);
    }

    /**
     * The Option the property holds on the state; none while it was never set.
     *
     * @param  ActorState  $state
     * @param  ReflectedProperty  $property
     * @return Option<mixed>
     */
    private static function optionIn(ActorState $state, ReflectedProperty $property): Option
    {
        if ($property->isInitializedOn($state)) {
            return $property->readFrom($state);
        }

        return new None();
    }

    /**
     * Whether the property is declared as an Option, which is none when no value is given.
     */
    private static function holdsOption(ReflectedProperty $property): bool
    {
        return $property->namedType()->filter(self::isOptionType(...))->isDefined();
    }

    /**
     * Whether the type is an Option.
     */
    private static function isOptionType(string $type): bool
    {
        return Reflector::matchesType($type, Option::class);
    }

    /**
     * The public properties that hold the state's own values.
     *
     * @param  ActorState  $state
     * @return list<ReflectedProperty>
     */
    private function valuePropertiesOf(ActorState $state): array
    {
        return self::$valueProperties[$state::class] ??= array_values(
            array_filter($this->reflectors->make($state)->properties(), self::holdsStateValue(...)),
        );
    }

    /**
     * Whether the property is one of the state's own values: public, of the object, and not the actor it belongs to.
     */
    private static function holdsStateValue(ReflectedProperty $property): bool
    {
        return $property->isPublic() && ! $property->isStatic() && $property->name() !== self::ACTOR_ID;
    }
}
