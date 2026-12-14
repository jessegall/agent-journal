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
use App\Engine\States\Exceptions\StateRefused;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * Every state the domains register, by the name each is stored under, with the roots of each actor type and the events
 * the states handle.
 */
final readonly class StateTypeRegistry
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The state class stored under the name.
     *
     * @param  string  $name
     * @return class-string<ActorState>
     */
    public function classOf(string $name): string
    {
        foreach ($this->all() as $class) {
            if ($this->hasName($class, $name)) {
                return $class;
            }
        }

        throw StateRefused::unknownType($name);
    }

    /**
     * Whether a domain that runs registers a state under the name. A renamed state whose saved frames keep the old name is as
     * unknown as one of a domain that is off.
     */
    public function knows(string $name): bool
    {
        return array_any($this->all(), fn (string $class): bool => $this->hasName($class, $name));
    }

    /**
     * The name the state is stored under.
     */
    public function nameOf(ActorState $state): string
    {
        return self::nameOfClass($state::class);
    }

    /**
     * The roots registered for the actor's type, in domain order.
     *
     * @param  Actor  $actor
     * @return list<class-string<ActorState>>
     */
    public function rootsOf(Actor $actor): array
    {
        $roots = [];

        foreach ($this->all() as $class) {
            if (self::isRootOf($class, $actor)) {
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
        $states = [];

        foreach ($this->domains->domains() as $domain) {
            $registered = array_values(array_filter($domain->states(), $this->domains->loads(...)));

            self::assertOneRootPerActorType($domain::class, $registered);

            $states = [
                ...$states,
                ...$registered,
            ];
        }

        return $states;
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
     * The name a state class is stored under.
     *
     * @param  class-string<ActorState>  $class
     * @return string
     */
    private static function nameOfClass(string $class): string
    {
        $reflector = Reflector::of($class);

        if (! $reflector->hasAttribute(State::class)) {
            throw StateRefused::unnamed($class);
        }

        return $reflector->attribute(State::class)->name;
    }

    /**
     * Whether the state class is a root of the actor's type.
     *
     * @param  class-string<ActorState>  $class
     * @param  Actor  $actor
     * @return bool
     */
    private static function isRootOf(string $class, Actor $actor): bool
    {
        return array_any(self::actorTypeOf($class), static fn (string $type): bool => self::isOfType($actor, $type));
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

        foreach (Reflector::of($class)->methods() as $method) {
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

    /**
     * Whether the state class has the name.
     *
     * @param  class-string<ActorState>  $class
     * @param  string  $name
     * @return bool
     */
    private function hasName(string $class, string $name): bool
    {
        return self::nameOfClass($class) === $name;
    }
}
