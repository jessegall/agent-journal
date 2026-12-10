<?php

declare(strict_types=1);

namespace App\Deprecated\States\Declarations;

use App\Agents\Events\StateTypesRequested;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\ScriptedMomentRunner;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;
use App\Deprecated\States\Decisions\RecoveryOfferList;
use App\Deprecated\States\Decisions\WorkPush;
use App\Deprecated\States\Engine\Contracts\Work\TickableState;
use App\Deprecated\States\Engine\Enums\StackMoment;
use App\Deprecated\States\Exceptions\InvalidStateClass;
use App\Deprecated\States\Exceptions\InvalidStateMethod;
use App\Deprecated\States\Inputs\Contracts\HookHandler;
use App\Deprecated\States\StateParticipant;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\States\Declarations\StateMethod;

/**
 * Checks and caches effective hook and event declarations by state class.
 *
 * @deprecated
 */
final class StateMethodRegistry
{
    /**
     * The method every state asks before its listeners, which takes an Event but is no listener itself.
     */
    private const string LISTENS_TO = 'listensTo';

    /**
     * The types a hook method returns, and so the only ones an event method may return besides void.
     */
    private const array HOOK_REPLY_TYPES = [
        ReplyPiece::class,
        Command::class,
        Event::class,
        AgentState::class,
    ];

    /**
     * @var array<class-string<StateParticipant>, array{
     *     methods: array<string, StateMethod>, events: array<class-string<Event>, StateMethod>
     * }>
     */
    private array $byClass = [];

    /**
     * The event listeners the state class declares, by event.
     *
     * @param  class-string<StateParticipant>  $class
     * @return array<class-string<Event>, StateMethod>
     */
    public function eventsOf(string $class): array
    {
        return $this->declarationsFor($class)['events'];
    }

    /**
     * The state's method that listens to the event: the one typed on its class, or else the one typed on a group it
     * belongs to.
     *
     * @param  class-string<StateParticipant>  $class
     * @return Option<StateMethod>
     */
    public function methodFor(string $class, Event $event): Option
    {
        $events = $this->eventsOf($class);

        if ($this->knowsEvent($event, $events)) {
            return new Some($events[$event::class]);
        }

        $eventTypes = Reflector::of($event)->typeNames();
        $group = array_find_key($events, fn (StateMethod $method, string $type) => in_array($type, $eventTypes, true));

        if ($group === null) {
            return None::create();
        }

        return new Some($events[$group]);
    }

    /**
     * @return array<string, StateMethod>
     */
    public function forState(string $class): array
    {
        return $this->declarationsFor($class)['methods'];
    }

    /**
     * @return class-string<Event>|null
     */
    public function eventFor(ReflectedMethod $method): string|null
    {
        $name = $method->name();
        $parameterClass = $this->argumentClass($method);

        if ($this->isScriptFactListener($name, $parameterClass, $method)) {
            return null;
        }

        return $this->eventForListener($method, $name, $parameterClass);
    }

    /**
     * Whether the method declares void or never, or only the types a hook method returns: ReplyPiece, Command, Event,
     * AgentState and iterable.
     */
    private function repliesAsHooksDo(ReflectedMethod $method): bool
    {
        return $method->returnType()
            ->map(fn (DeclaredType $type) => $type->isVoid()
                || $type->isNamedAs('never')
                || $this->isHookReplyType($type))
            ->getOrElse(false);
    }

    private function isHookReplyType(DeclaredType $type): bool
    {
        if ($this->allowsNullArgument($type)) {
            return false;
        }

        if (! $type->isNamed()) {
            return array_all($type->members, fn (DeclaredType $member) => $this->isHookReplyType($member));
        }

        $name = $type->name();

        if ($name === Generator::class) {
            return true;
        }

        if ($type->isBuiltin()) {
            return false;
        }

        if (! Reflector::exists($name)) {
            return false;
        }

        $declared = Reflector::of($name);

        return array_any(
            self::HOOK_REPLY_TYPES,
            fn (string $reply) => in_array($reply, $declared->typeNames(), true),
        );
    }

    /**
     * @return array{methods: array<string, StateMethod>, events: array<class-string<Event>, StateMethod>}
     */
    private function declarationsFor(string $class): array
    {
        if (! Reflector::factory()->isSubclassOf($class, StateParticipant::class)) {
            throw InvalidStateClass::for($class);
        }

        return $this->byClass[$class] ??= $this->discover(Reflector::of($class));
    }

    /**
     * @param  Reflector<StateParticipant>  $state
     * @return array{methods: array<string, StateMethod>, events: array<class-string<Event>, StateMethod>}
     */
    private function discover(Reflector $state): array
    {
        if ($state->isAbstract()) {
            throw InvalidStateClass::for($state->name());
        }

        $hooks = Reflector::of(HookHandler::class);
        $methods = [];
        $events = [];

        foreach ($state->methods() as $method) {
            $name = $method->name();
            $declared = StateMethod::fromMethod($state->name(), $method);
            $this->assertRepliesOneByOne($method);

            if ($hooks->hasMethod($name)) {
                if ($this->isHookOverride($method, $hooks->method($name))) {
                    $methods[$name] = $declared;
                }

                continue;
            }

            $event = $this->eventFor($method);

            if ($event !== null) {
                $events[$event] = $declared;
            }
        }

        return [
            'methods' => [
                ...$methods,
                ...$events,
            ],
            'events' => $events,
        ];
    }

    /**
     * Refuses a hook, event or lifecycle method of a state that declares several answers as an array or an iterable:
     * several answers are yielded, so only a Generator declares them, and an array is refused when the states load,
     * never when the method runs.
     */
    private function assertRepliesOneByOne(ReflectedMethod $method): void
    {
        $isStateMoment = str_starts_with($method->name(), 'on') && $this->isPublicInstanceMethod($method);

        $declaresMany = $method->returnType()
            ->map(fn (DeclaredType $type) => $this->namesArrayOrIterable($type))
            ->getOrElse(false);

        $hasManyMomentEffects = $isStateMoment && $declaresMany;

        if ($hasManyMomentEffects) {
            throw InvalidStateMethod::for($method, 'must declare several answers as a Generator, never an array or an iterable.');
        }
    }

    private function namesArrayOrIterable(DeclaredType $type): bool
    {
        if (! $type->isNamed()) {
            return array_any($type->members, fn (DeclaredType $member) => $this->namesArrayOrIterable($member));
        }

        return in_array($type->name(), ['array', 'iterable'], true);
    }

    private function isHookOverride(ReflectedMethod $method, ReflectedMethod $hook): bool
    {
        if ($method->declaringClass()->name() === StateParticipant::class) {
            return false;
        }

        if ($this->hasMismatchedHookSignature($method, $hook)) {
            throw InvalidStateMethod::for($method, 'must match the signature on '.HookHandler::class.'.');
        }

        return true;
    }

    private function hasEventMethodName(string $name): bool
    {
        return str_starts_with($name, 'on') && ctype_upper(substr($name, 2, 1));
    }

    /**
     * Whether the method takes its event first and, after it, only resolvers the engine builds for the event.
     */
    private function hasRequiredArgument(ReflectedMethod $method): bool
    {
        $parameters = $method->parameters();

        if (! $this->hasParameters($parameters)) {
            return false;
        }

        $parameter = array_shift($parameters);

        foreach ($parameters as $trailing) {
            if (! ResolverFactory::isReaderParameter($trailing)) {
                return false;
            }
        }

        return ! $parameter->allowsNull()
            && ! $parameter->isOptional()
            && ! $parameter->isVariadic()
            && ! $parameter->isPassedByReference();
    }

    private function argumentClass(ReflectedMethod $method): string|null
    {
        return $method->firstParameterClass()->getOrElse(null);
    }

    private function isPublicInstanceMethod(ReflectedMethod $method): bool
    {
        return $method->isPublic() && ! $method->isStatic() && ! $method->isAbstract();
    }

    /**
     * @return class-string<Event>
     */
    private function listenerEvent(ReflectedMethod $method, string|null $parameterClass, bool $takesEvent): string
    {
        $name = $method->name();

        if ($this->hasInvalidEventSignature($parameterClass, $takesEvent, $method)) {
            throw InvalidStateMethod::for($method, 'must be a public instance method with one required Event.');
        }

        $event = Reflector::of($parameterClass);

        if ($this->hasUnsupportedEventType($event, $parameterClass)) {
            throw InvalidStateMethod::for($method, 'must receive an application event available to live states.');
        }

        $expected = 'on'.$event->shortName();

        if ($this->hasWrongListenerName($name, $expected)) {
            throw InvalidStateMethod::for($method, "must be named {$expected}.");
        }

        $returnsStackWork = $method->returnType()
            ->map(fn (DeclaredType $type) => $type->isNamedAs(WorkPush::class)
                || $type->isNamedAs(RecoveryOfferList::class))
            ->getOrElse(false);

        if ($this->hasIncompatibleListenerReply($returnsStackWork, $method)) {
            throw InvalidStateMethod::for($method, 'must return void or what a hook returns: an AnswerPart, a Command, an Event, an AgentState to push or a Generator of them, never null, an array or an iterable.');
        }

        return $event->name();
    }

    /** @return class-string<Event>|null */
    private function eventForListener(ReflectedMethod $method, string $name, string|null $parameterClass = null): string|null
    {
        $takesEvent = $parameterClass !== null
            && Reflector::factory()->is($parameterClass, Event::class);

        if ($this->isReservedStateMethod($name)) {
            $usesReservedListenerName = $takesEvent && $name !== self::LISTENS_TO;

            if ($usesReservedListenerName) {
                throw InvalidStateMethod::for($method, 'uses a reserved state method name for an event listener.');
            }

            return null;
        }

        if ($this->isOrdinaryMethod($name, $takesEvent)) {
            return null;
        }

        return $this->listenerEvent($method, $parameterClass, $takesEvent);
    }

    /** @phpstan-assert-if-true !array{} $parameters */
    private function hasParameters(mixed $parameters): bool
    {
        return $parameters !== [];
    }

    /** @param  array<array-key, mixed>  $events */
    private function knowsEvent(Event $event, array $events): bool
    {
        return array_key_exists($event::class, $events);
    }

    private function isScriptFactListener(
        mixed $name,
        string|null $parameterClass,
        ReflectedMethod $method,
    ): bool {
        return $name === 'handleFact' && $parameterClass === Event::class
            && $method->declaringClass()->implements(ScriptedMomentRunner::class);
    }

    private function allowsNullArgument(DeclaredType $type): bool
    {
        return (bool) ($type->allowsNull);
    }

    private function hasMismatchedHookSignature(
        ReflectedMethod $method,
        ReflectedMethod $hook,
    ): bool {
        return $method->name() !== $hook->name()
            || ! $this->isPublicInstanceMethod($method)
            || ! $this->hasRequiredArgument($method)
            || $this->argumentClass($method) !== $this->argumentClass($hook);
    }

    /** @phpstan-assert-if-false =class-string<Event> $parameterClass */
    private function hasInvalidEventSignature(
        string|null $parameterClass,
        bool $takesEvent,
        ReflectedMethod $method,
    ): bool {
        return $parameterClass === null
            || ! Reflector::extendsType($parameterClass, Event::class)
            || ! $takesEvent
            || ! $this->hasRequiredArgument($method)
            || ! $this->isPublicInstanceMethod($method);
    }

    /** @param  \App\Support\Reflection\Reflector<*>  $event */
    private function hasUnsupportedEventType(
        Reflector $event,
        string|null $parameterClass = null,
    ): bool {
        return $event->isEnum() || $parameterClass === StateTypesRequested::class;
    }

    private function hasWrongListenerName(mixed $name, mixed $expected): bool
    {
        return $name !== $expected;
    }

    private function hasIncompatibleListenerReply(
        mixed $returnsStackWork,
        ReflectedMethod $method,
    ): bool {
        return ! $returnsStackWork && ! $this->repliesAsHooksDo($method);
    }

    private function isReservedStateMethod(string $name): bool
    {
        return Reflector::of(AgentState::class)->hasMethod($name)
            || Reflector::of(TickableState::class)->hasMethod($name)
            || StackMoment::tryFrom($name) !== null;
    }

    private function isOrdinaryMethod(string $name, mixed $takesEvent): bool
    {
        return ! $this->hasEventMethodName($name) && ! $takesEvent;
    }
}
