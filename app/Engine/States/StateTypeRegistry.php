<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Exceptions\StateRefused;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * Every state the domains register, by the name each is stored under, with the roots of each actor type and the events
 * the states handle.
 */
final class StateTypeRegistry
{
    /**
     * @var list<class-string<ActorState>>|null
     */
    private array|null $states = null;

    /**
     * @var array<string, class-string<ActorState>>|null
     */
    private array|null $classesByName = null;

    /**
     * The State attribute of each state class read so far.
     *
     * @var array<class-string<ActorState>, State>
     */
    private array $declarations = [];

    public function __construct(private readonly DomainRegistry $domains) {}

    /**
     * The state class stored under the name.
     *
     * @param  string  $name
     * @return class-string<ActorState>
     */
    public function classOf(string $name): string
    {
        return $this->classesByName()[$name] ?? throw StateRefused::unknownType($name);
    }

    /**
     * The State attribute of the state class: its name, whether it is a root, where it stands and what keys it.
     *
     * @param  class-string<ActorState>  $class
     * @return State
     */
    public function declarationOf(string $class): State
    {
        return $this->declarations[$class] ??= Reflector::of($class)->attribute(State::class);
    }

    /**
     * Whether a domain that runs registers a state under the name. A renamed state whose saved frames keep the old name is as
     * unknown as one of a domain that is off.
     */
    public function knows(string $name): bool
    {
        return isset($this->classesByName()[$name]);
    }

    /**
     * The name the state is stored under.
     */
    public function nameOf(ActorState $state): string
    {
        return self::nameOfClass($state::class);
    }

    /**
     * The roots registered for the actor's type, in domain order; each actor type is checked against the actor once.
     *
     * @param  Actor  $actor
     * @return list<class-string<ActorState>>
     */
    public function rootsOf(Actor $actor): array
    {
        $isOfType = [];
        $roots = [];

        foreach ($this->all() as $class) {
            foreach (self::actorTypeOf($class) as $type) {
                $isOfType[$type] ??= self::isOfType($actor, $type);
            }

            if (array_any(self::actorTypeOf($class), static fn (string $type): bool => $isOfType[$type])) {
                $roots[] = $class;
            }
        }

        return $roots;
    }

    /**
     * The actor types some root is registered for.
     *
     * @return list<class-string<Actor>|class-string<ActorType>>
     */
    public function actorTypes(): array
    {
        return $this->gatheredFrom(self::actorTypeOf(...));
    }

    /**
     * The names of the states that handle this event.
     *
     * @param  class-string  $event
     * @return list<string>
     */
    public function stateNamesListeningTo(string $event): array
    {
        $listeners = [];

        foreach ($this->all() as $class) {
            if (self::handles($class, $event)) {
                $listeners[] = self::nameOfClass($class);
            }
        }

        return $listeners;
    }

    /**
     * The state classes that answer every event they have no method of their own for.
     *
     * @return list<class-string<ActorState>>
     */
    public function anyEventClasses(): array
    {
        return array_values(array_filter($this->all(), static fn (string $class): bool => Reflector::isStrictSubtype($class, AnyEventReceiver::class)));
    }

    /**
     * What each state names, gathered once each.
     *
     * @template TName of string
     *
     * @param  callable(class-string<ActorState>): list<TName>  $namesOf
     * @return list<TName>
     */
    private function gatheredFrom(callable $namesOf): array
    {
        $names = array_map($namesOf, $this->all());

        return array_values(array_unique(array_merge(...$names)));
    }

    /**
     * Every state class the domains register, without those that need a domain that is off.
     *
     * @return list<class-string<ActorState>>
     */
    private function all(): array
    {
        return $this->states ??= $this->gatherStates();
    }

    /**
     * The state classes of every running domain, each domain's roots checked.
     *
     * @return list<class-string<ActorState>>
     */
    private function gatherStates(): array
    {
        $states = [];

        foreach ($this->domains->domains() as $domain) {
            $registered = array_values(array_filter($domain->states(), $this->domains->loads(...)));

            self::assertOneRootPerActorType($domain::class, $registered);

            array_map(self::assertKeyFields(...), $registered);

            $states = [
                ...$states,
                ...$registered,
            ];
        }

        return $states;
    }

    /**
     * Every state class by the name it is stored under.
     *
     * @return array<string, class-string<ActorState>>
     */
    private function classesByName(): array
    {
        return $this->classesByName ??= array_column(array_map(self::namedClassOf(...), $this->all()), 1, 0);
    }

    /**
     * The state class with the name it is stored under, as a pair.
     *
     * @param  class-string<ActorState>  $class
     * @return array{0: string, 1: class-string<ActorState>}
     */
    private static function namedClassOf(string $class): array
    {
        return [
            self::nameOfClass($class),
            $class,
        ];
    }

    /**
     * Refuses a domain that registers two root states for one actor type.
     *
     * @param  string  $domain
     * @param  list<class-string<ActorState>>  $states
     */
    private static function assertOneRootPerActorType(string $domain, array $states): void
    {
        $actorTypes = array_merge(...array_map(self::actorTypeOf(...), $states));
        $repeated = array_keys(array_filter(array_count_values($actorTypes), static fn (int $count): bool => $count > 1));

        foreach ($repeated as $actorType) {
            throw StateRefused::secondRoot($domain, $actorType);
        }
    }

    /**
     * Fails for a state that keys its children by a field that is no public string property of it.
     *
     * @param  class-string<ActorState>  $class
     */
    private static function assertKeyFields(string $class): void
    {
        $reflector = Reflector::of($class);
        $fields = $reflector->attribute(State::class)->uniqueBy;

        if ($fields === null) {
            return;
        }

        foreach ($fields as $field) {
            $isKeyField = $reflector->hasProperty($field) && $reflector->property($field)->isPublicString();

            if (! $isKeyField) {
                throw StateRefused::badKeyField($class, $field);
            }
        }
    }

    /**
     * The name a state class is stored under.
     *
     * @param  class-string<ActorState>  $class
     * @return string
     */
    public static function nameOfClass(string $class): string
    {
        $reflector = Reflector::of($class);

        if (! $reflector->hasAttribute(State::class)) {
            throw StateRefused::unnamed($class);
        }

        return $reflector->attribute(State::class)->name;
    }

    /**
     * Whether the actor is of the type: an instance of it, or, for an actor known only by its id, a record of it.
     *
     * @param  Actor  $actor
     * @param  class-string<Actor>|class-string<ActorType>  $type  a class of actor, or a type of actor that says whom it includes
     * @return bool
     */
    private static function isOfType(Actor $actor, string $type): bool
    {
        if (Reflector::isStrictSubtype($type, ActorType::class)) {
            return Container::getInstance()->make($type)->includes($actor);
        }

        if (Reflector::of($type)->isInstance($actor)) {
            return true;
        }

        return Reflector::isStrictSubtype($type, Model::class) && $type::query()->find($actor->getKey()) !== null;
    }

    /**
     * Whether the state handles the event, by a method taking it or taking one of its parents.
     *
     * @param  class-string<ActorState>  $class
     * @param  class-string  $event
     * @return bool
     */
    private static function handles(string $class, string $event): bool
    {
        foreach (self::eventsOf($class) as $handled) {
            if (Reflector::matchesType($event, $handled)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The actor types the state class is a root of.
     *
     * @param  class-string<ActorState>  $class
     * @return list<class-string<Actor>|class-string<ActorType>>
     */
    private static function actorTypeOf(string $class): array
    {
        $reflector = Reflector::of($class);

        $isRoot = $reflector->hasAttribute(State::class) && $reflector->attribute(State::class)->isRoot;

        if (! $isRoot) {
            return [];
        }

        return [
            $reflector->attribute(State::class)->actorType,
        ];
    }

    /**
     * The events a state's on<Event> methods take.
     *
     * @param  class-string<ActorState>  $class
     * @return list<class-string>
     */
    private static function eventsOf(string $class): array
    {
        $events = [];
        $isAnyEventReceiver = Reflector::isStrictSubtype($class, AnyEventReceiver::class);

        foreach (Reflector::of($class)->methods() as $method) {
            if ($isAnyEventReceiver && $method->name() === 'onEvent') {
                continue;
            }

            $events = [
                ...$events,
                ...self::eventOf($method),
            ];
        }

        return $events;
    }

    /**
     * The event an on<Event> method takes; none for any other method.
     *
     * @param  ReflectedMethod  $method
     * @return list<class-string>
     */
    private static function eventOf(ReflectedMethod $method): array
    {
        $parameters = $method->parameters();
        $isListening = str_starts_with($method->name(), 'on') && count($parameters) === 1;

        if (! $isListening) {
            return [];
        }

        $type = $parameters[0]->type()->filter(self::namesEvent(...));

        return $type->map(static fn (DeclaredType $declared): array => [$declared->className()])->getOrElse([]);
    }

    /**
     * Whether the type names an event.
     */
    private static function namesEvent(DeclaredType $type): bool
    {
        return $type->namesClass() && Reflector::matchesType($type->className(), BusMessage::class);
    }
}
