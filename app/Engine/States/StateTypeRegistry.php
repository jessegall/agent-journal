<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\Triggers\Contracts\Trigger;
use Illuminate\Container\Container;

/**
 * Every state the domains register, by the name each is stored under, with the roots of each actor type and the events
 * the states handle.
 */
final class StateTypeRegistry
{
    /**
     * The states, once checked.
     *
     * @var ClassSelection<ActorState>
     */
    private ClassSelection $states;

    /**
     * The names of the states that handle each event read so far.
     *
     * @var array<class-string, list<string>>
     */
    private array $listeners = [];

    /**
     * The names of the states that can answer each hook read so far, by the hook's value.
     *
     * @var array<string, list<string>>
     */
    private array $answering = [];

    /**
     * The states that act on each event read so far only for the actors it names, with the properties naming them.
     *
     * @var array<class-string, array<string, list<string>>>
     */
    private array $boundListeners = [];

    /**
     * Whether each state read so far can say something about the next tool, by its name.
     *
     * @var array<string, bool>
     */
    private array $ruling = [];

    /**
     * The names of the states of each set of kinds read so far, by those kinds.
     *
     * @var array<string, list<string>>
     */
    private array $byClasses = [];

    /**
     * Whether each event read so far is one after which no card holds, by its class.
     *
     * @var array<class-string, bool>
     */
    private array $staleEvents = [];

    public function __construct(private readonly Journal $journal, private readonly ReflectorFactory $reflectors) {}

    /**
     * The state class stored under the name.
     *
     * @param  string  $name
     * @return class-string<ActorState>
     */
    public function classOf(string $name): string
    {
        foreach (Option::fromArraysValue($this->statesByName(), $name) as $found) {
            return $found->name;
        }

        throw StateRefused::unknownType($name);
    }

    /**
     * Whether a state of the journal is stored under the name.
     */
    public function isDeclared(string $name): bool
    {
        return Option::fromArraysValue($this->statesByName(), $name)->isDefined();
    }

    /**
     * Refuses a state that no running domain lists, as it would be saved and never called.
     */
    public function assertListed(ActorState $state): void
    {
        if (! in_array($state::class, $this->states()->names(), true)) {
            throw StateRefused::unlisted($state::class);
        }
    }

    /**
     * The State attribute of the state class: its name, whether it is a root, where it stands and what keys it.
     *
     * @param  class-string<ActorState>  $class
     * @return State
     */
    public function declarationOf(string $class): State
    {
        return $this->reflectors->make($class)->attribute(State::class);
    }

    /**
     * The key fields that make one child of the state class under one parent; none for a class without them.
     *
     * @param  class-string<ActorState>  $class
     * @return Option<list<string>>
     */
    public function keyFieldsOf(string $class): Option
    {
        return $this->declarationOf($class)->uniqueBy;
    }

    /**
     * Whether a domain that runs registers a state under the name. A renamed state whose saved frames keep the old name is as
     * unknown as one of a domain that is off.
     */
    public function knows(string $name): bool
    {
        return isset($this->statesByName()[$name]);
    }

    /**
     * Whether a state stored under the name, or one of its behaviours, can say something about the next tool.
     */
    public function canRuleTools(string $name): bool
    {
        return $this->ruling[$name] ??= $this->isRuling($this->classOf($name));
    }

    /**
     * Whether a state of the class, or one of its behaviours, can say something about the next tool, worked out anew.
     *
     * @param  class-string<ActorState>  $class
     * @return bool
     */
    private function isRuling(string $class): bool
    {
        $reflector = $this->reflectors->make($class);
        $givesRules = $reflector->implements(ToolRuleSource::class) && ! $reflector->uses(HasNoToolRules::class);
        $hasBehaviours = $reflector->declaringClassOf('behaviours') !== ActorState::class;

        return $givesRules || $hasBehaviours || $this->isHandledBy($class, HookType::ToolRequested);
    }

    /**
     * Whether a state stored under the name can ever be done: a class that never says so stays until its actor goes.
     */
    public function canFinish(string $name): bool
    {
        $reflector = $this->reflectors->make($this->classOf($name));

        return $reflector->declaringClassOf('isFinished') !== ActorState::class;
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

        foreach ($this->states()->names() as $class) {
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
     * The names of the states that handle this event.
     *
     * @param  class-string  $event
     * @return list<string>
     */
    public function stateNamesListeningTo(string $event): array
    {
        return $this->listeners[$event] ??= $this->listenersOf($event);
    }

    /**
     * The names of the states that may answer the hook: with a method marked for it, or with one of their behaviours.
     *
     * @param  HookType  $hook
     * @return list<string>
     */
    public function stateNamesHandling(HookType $hook): array
    {
        return $this->answering[$hook->value] ??= $this->statesHandling($hook);
    }

    /**
     * The names of the states that are one of these classes or fill in one of these contracts.
     *
     * @param  class-string  ...$classes
     * @return list<string>
     */
    public function stateNamesLike(string ...$classes): array
    {
        return $this->byClasses[implode('|', $classes)] ??= $this->statesLike(array_values($classes));
    }

    /**
     * Those of the named states that a user can hold: all but the roots of another type of actor.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function namesUsersCanHold(array $names): array
    {
        return array_values(array_filter($names, $this->canUserHold(...)));
    }

    /**
     * Whether the state answers the hook, with a method marked for it on the state or on one of its behaviours.
     */
    public function answers(ActorState $state, HookType $hook): bool
    {
        return array_any(
            [$state, ...$state->behaviours()],
            fn (StateReceiver $receiver): bool => $this->isHandledBy($receiver::class, $hook),
        );
    }

    /**
     * The states that listen to the event from any actor, by name.
     *
     * @param  class-string  $event
     * @return list<string>
     */
    public function unboundListenersOf(string $event): array
    {
        return array_values(
            array_diff($this->stateNamesListeningTo($event), array_keys($this->boundListenersOf($event))),
        );
    }

    /**
     * The states that act on the event only for the actors it names, by name, each with the properties of the event
     * that name those actors.
     *
     * @param  class-string  $event
     * @return array<string, list<string>>
     */
    public function boundListenersOf(string $event): array
    {
        return $this->boundListeners[$event] ??= $this->boundListenersFor($event);
    }

    /**
     * Whether a state named the event, or what it extends, as one after which its rules about tools may not hold.
     *
     * @param  class-string  $event
     * @return bool
     */
    public function makesCardsStale(string $event): bool
    {
        return $this->staleEvents[$event] ??= array_any(
            $this->staleEventNames(),
            Reflector::matchesType($event, ?),
        );
    }

    /**
     * Whether a user can hold the state stored under the name.
     */
    private function canUserHold(string $name): bool
    {
        $declaration = $this->declarationOf($this->classOf($name));
        $isForNamedType = Reflector::isStrictSubtype($declaration->actorType, ActorType::class);

        return ! $declaration->isRoot || ! $isForNamedType || $declaration->actorType === UserActorType::class;
    }

    /**
     * The state classes that answer every event they have no method of their own for.
     *
     * @return list<class-string<ActorState>>
     */
    public function anyEventClasses(): array
    {
        return $this->states()->implementing(AnyEventReceiver::class)->names();
    }

    /**
     * Every state the domains register, without those that need a domain that is off; refused as a whole when one of them
     * is declared wrong.
     *
     * @return ClassSelection<ActorState>
     */
    private function states(): ClassSelection
    {
        return $this->states ??= $this->checkedStates();
    }

    /**
     * The states of every running domain, each domain's roots and each state's key fields checked.
     *
     * @return ClassSelection<ActorState>
     */
    private function checkedStates(): ClassSelection
    {
        $states = $this->journal->states();

        foreach ($states->names() as $class) {
            self::nameOfClass($class);

            self::assertKeyFields($class);

            if (! is_a($class, ToolRuleSource::class, true) && $this->isHandledBy($class, HookType::ToolRequested)) {
                throw StateRefused::missingToolRules($class);
            }
        }

        foreach ($this->journal->domains()->names() as $domain) {
            self::assertOneRootPerActorType($domain, $states->ownedBy([$domain])->names());
        }

        return $states;
    }

    /**
     * Every state by the name it is stored under; refused when two states have one name.
     *
     * @return array<string, JournalClass<ActorState>>
     */
    private function statesByName(): array
    {
        return $this->states()->keyedBy(State::class, 'name', StateRefused::duplicateName(...));
    }

    /**
     * The events the states and the triggers named with StaleAfter, and that of a changed setting, as a state may read
     * any of them.
     *
     * @return list<class-string>
     */
    private function staleEventNames(): array
    {
        $names = [SettingUpdated::class];

        $triggers = $this->journal->extensions()->implementing(Trigger::class)->names();

        foreach ([...$this->states()->names(), ...$triggers] as $class) {
            foreach ($this->reflectors->make($class)->findAttribute(StaleAfter::class) as $stale) {
                array_push($names, ...$stale->events);
            }
        }

        return array_values(array_unique($names));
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

        $repeated = array_keys(
            array_filter(array_count_values($actorTypes), static fn (int $count): bool => $count > 1),
        );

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
        $declaration = $reflector->attribute(State::class);

        foreach ($declaration->uniqueBy->getOrElse([]) as $field) {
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
     * Whether the actor is of the type: an instance of the class, or one the type includes.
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

        return Reflector::of($type)->isInstance($actor);
    }

    /**
     * The properties of the event that name the actors each state acts for, by the name of the state, worked out anew.
     *
     * @param  class-string  $event
     * @return array<string, list<string>>
     */
    private function boundListenersFor(string $event): array
    {
        $bound = [];

        foreach ($this->states()->names() as $class) {
            foreach (self::actorPropertiesOf($class, $event) as $properties) {
                $bound[self::nameOfClass($class)] = $properties;
            }
        }

        return $bound;
    }

    /**
     * The properties of the event that name the actors the state acts for; none when one of its methods listens to the
     * event from any actor, or when it has no method for it.
     *
     * @param  class-string<ActorState>  $class
     * @param  class-string  $event
     * @return Option<list<string>>
     */
    private static function actorPropertiesOf(string $class, string $event): Option
    {
        $properties = [];

        foreach (Reflector::of($class)->methods() as $method) {
            $handled = array_filter(
                self::eventOf($method),
                Reflector::matchesType($event, ?),
            );

            if ($handled === []) {
                continue;
            }

            $attribute = $method->findAttribute(ForActor::class);

            if ($attribute->isEmpty()) {
                return None::create();
            }

            $properties[] = $attribute->get()->property;
        }

        return Option::when($properties !== [], static fn (): array => $properties);
    }

    /**
     * The names of the states that handle the event.
     *
     * @param  class-string  $event
     * @return list<string>
     */
    private function listenersOf(string $event): array
    {
        $listeners = [];

        foreach ($this->states()->names() as $class) {
            if (self::handles($class, $event)) {
                $listeners[] = self::nameOfClass($class);
            }
        }

        return $listeners;
    }

    /**
     * The names of the states of any of the kinds, worked out anew.
     *
     * @param  list<class-string>  $classes
     * @return list<string>
     */
    private function statesLike(array $classes): array
    {
        $alike = array_values(array_filter($this->states()->names(), self::isLikeAny(?, $classes)));

        return array_map(self::nameOfClass(...), $alike);
    }

    /**
     * The names of the states that can answer the hook, worked out anew.
     *
     * @param  HookType  $hook
     * @return list<string>
     */
    private function statesHandling(HookType $hook): array
    {
        $names = [];

        foreach ($this->states()->names() as $class) {
            $hasBehaviours = $this->reflectors->make($class)->declaringClassOf('behaviours') !== ActorState::class;

            if ($hasBehaviours || $this->isHandledBy($class, $hook)) {
                $names[] = self::nameOfClass($class);
            }
        }

        return $names;
    }

    /**
     * Whether a method of the class is marked as answering the hook.
     *
     * @param  class-string<StateReceiver>  $class
     * @param  HookType  $hook
     * @return bool
     */
    public function isHandledBy(string $class, HookType $hook): bool
    {
        return array_any($this->reflectors->make($class)->methods(), self::isMarkedFor(?, $hook));
    }

    /**
     * Whether the method is marked as answering the hook.
     */
    private static function isMarkedFor(ReflectedMethod $method, HookType $hook): bool
    {
        return $method->findAttribute(Hook::class)
            ->filter(static fn (Hook $marked): bool => $marked->type === $hook)
            ->isDefined();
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

        return [$reflector->attribute(State::class)->actorType];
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

            $events = [...$events, ...self::eventOf($method)];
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
     * Whether the class is of one of the given types.
     *
     * @param  string  $class
     * @param  list<class-string>  $classes
     * @return bool
     */
    private static function isLikeAny(string $class, array $classes): bool
    {
        return array_any($classes, Reflector::matchesType($class, ?));
    }
}
