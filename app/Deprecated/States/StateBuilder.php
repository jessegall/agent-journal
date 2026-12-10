<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Contracts\StartPayload;
use App\Deprecated\States\Contracts\StateBuilder as StateBuilderContract;
use App\Deprecated\States\Exceptions\StartPayloadRefused;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Illuminate\Container\Container;
use PhpOption\Option;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\States\AgentState;

/**
 * Makes a new state from what it starts from: the one registered state class that takes the payload, or the class
 * named, checked against the first parameter of its constructor, so a payload the state does not take is refused
 * where the state is made. The container of the request in hand gives the state's collaborators.
 *
 * @deprecated
 */
final readonly class StateBuilder implements StateBuilderContract
{
    public function __construct(private StateTypeCatalogue $types) {}

    /**
     * The new state the payload starts: the one registered state class whose constructor takes it.
     *
     * @throws StartPayloadRefused when no state, or more than one, takes the payload
     */
    public function make(StartPayload $payload): AgentState
    {
        $recipients = $this->recipientClasses($payload);

        if (! $this->hasRecipients($recipients)) {
            throw StartPayloadRefused::noRecipient($payload);
        }

        if ($this->hasMultipleRecipients($recipients)) {
            throw StartPayloadRefused::sharedBy($payload, $recipients);
        }

        return $this->build($recipients[0], $payload);
    }

    /**
     * The new state of the class named, started from the payload, as for a payload two states share.
     *
     * @template TState of AgentState
     *
     * @param  class-string<TState>  $class
     * @return TState
     *
     * @throws StartPayloadRefused when the class does not start from the payload
     */
    public function makeAs(string $class, StartPayload $payload): AgentState
    {
        if (! self::takes($class, $payload)) {
            throw StartPayloadRefused::of($class, $payload);
        }

        return $this->build($class, $payload);
    }

    /**
     * Whether the state class starts from the payload: the first parameter of its constructor takes it.
     *
     * @param  class-string  $class
     */
    public static function takes(string $class, StartPayload $payload): bool
    {
        if (! Reflector::factory()->isSubclassOf($class, AgentState::class)) {
            return false;
        }

        return self::startParameterOf($class)
            ->flatMap(fn (ReflectedParameter $start) => $start->type())
            ->map(fn ($type) => $type->accepts($payload))
            ->getOrElse(false);
    }

    /**
     * Whether the state class names the payload class among what it starts from, asked before any payload exists.
     *
     * @param  class-string<AgentState>  $stateClass
     * @param  class-string<StartPayload>  $payloadClass
     */
    public static function startsFrom(string $stateClass, string $payloadClass): bool
    {
        return in_array($payloadClass, self::payloadClassesOf($stateClass), true);
    }

    /**
     * The classes the first parameter of the state's constructor names: the payloads it starts from, or none when it
     * has no constructor or that parameter names no class.
     *
     * @param  class-string<AgentState>  $class
     * @return list<string>
     */
    public static function payloadClassesOf(string $class): array
    {
        return self::startParameterOf($class)
            ->flatMap(fn (ReflectedParameter $start) => $start->type())
            ->map(fn ($type) => $type->classNames())
            ->getOrElse([]);
    }

    /**
     * The parameter a state's constructor takes its start payload in: its first.
     *
     * @param  class-string<AgentState>  $class
     * @return Option<ReflectedParameter>
     */
    private static function startParameterOf(string $class): Option
    {
        return Reflector::of($class)->constructor()->flatMap(
            fn ($constructor) => Option::fromValue($constructor->parameters()[0] ?? null),
        );
    }

    /**
     * @template TState of AgentState
     *
     * @param  class-string<TState>  $class
     * @return TState
     */
    private function build(string $class, StartPayload $payload): AgentState
    {
        $start = self::startParameterOf($class)->get();

        return Container::getInstance()->make($class, [$start->name() => $payload]);
    }

    /** @return list<class-string<AgentState>> */
    private function recipientClasses(StartPayload $payload): array
    {
        $takingTypes = array_filter(
            $this->types->registry()->types(),
            fn (RegisteredStateType $type) => self::takes($type->stateClass, $payload),
        );

        $classes = array_map(fn (RegisteredStateType $type) => $type->stateClass, $takingTypes);
        $stateClasses = array_unique($classes);

        return array_values($stateClasses);
    }

    /**
     * @param  array<array-key, mixed>  $recipients
     *
     * @phpstan-assert-if-true !array{} $recipients
     */
    private function hasRecipients(array $recipients): bool
    {
        return $recipients !== [];
    }

    /** @param  array<array-key, mixed>  $recipients */
    private function hasMultipleRecipients(array $recipients): bool
    {
        return count($recipients) > 1;
    }
}
