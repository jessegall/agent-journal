<?php

declare(strict_types=1);

namespace App\Stacks;

use App\Stacks\Contracts\StartPayload;
use App\Stacks\Exceptions\StartPayloadRefused;
use App\Stacks\StateLoading\RegisteredStateType;
use App\Support\ReflectedParameter;
use App\Support\Reflector;
use Illuminate\Container\Container;
use PhpOption\Option;

/**
 * Makes a new state from what it starts from: the one registered state class that takes the payload, or the class
 * named, checked against the first parameter of its constructor, so a payload the state does not take is refused
 * where the state is made. The container of the request in hand gives the state's collaborators.
 */
final readonly class States
{
    public function __construct(private StateTypes $types) {}

    /**
     * The new state the payload starts: the one registered state class whose constructor takes it.
     *
     * @throws StartPayloadRefused when no state, or more than one, takes the payload
     */
    public function make(StartPayload $payload): AgentState
    {
        $takers = array_values(array_unique(array_map(
            fn (RegisteredStateType $type) => $type->stateClass,
            array_filter($this->types->registry()->types(), fn (RegisteredStateType $type) => self::takes(
                $type->stateClass,
                $payload,
            )),
        )));

        if ($takers === []) {
            throw StartPayloadRefused::noTaker($payload);
        }

        if (count($takers) > 1) {
            throw StartPayloadRefused::sharedBy($payload, $takers);
        }

        return $this->build($takers[0], $payload);
    }

    /**
     * The new state of the class named, started from the payload, as for a payload two states share.
     *
     * @template TState of AgentState
     *
     * @param  class-string<TState>  $stateClass
     * @return TState
     *
     * @throws StartPayloadRefused when the class does not start from the payload
     */
    public function makeAs(string $stateClass, StartPayload $payload): AgentState
    {
        if (! self::takes($stateClass, $payload)) {
            throw StartPayloadRefused::of($stateClass, $payload);
        }

        $state = $this->build($stateClass, $payload);
        assert($state instanceof $stateClass);

        return $state;
    }

    /**
     * Whether the state class starts from the payload: the first parameter of its constructor takes it.
     *
     * @param  class-string<AgentState>  $stateClass
     */
    public static function takes(string $stateClass, StartPayload $payload): bool
    {
        return self::startParameterOf($stateClass)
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
     * @param  class-string<AgentState>  $stateClass
     * @return list<string>
     */
    public static function payloadClassesOf(string $stateClass): array
    {
        return self::startParameterOf($stateClass)
            ->flatMap(fn (ReflectedParameter $start) => $start->type())
            ->map(fn ($type) => $type->classNames())
            ->getOrElse([]);
    }

    /**
     * The parameter a state's constructor takes its start payload in: its first.
     *
     * @param  class-string<AgentState>  $stateClass
     * @return Option<ReflectedParameter>
     */
    private static function startParameterOf(string $stateClass): Option
    {
        return Reflector::of($stateClass)->constructor()->flatMap(
            fn ($constructor) => Option::fromValue($constructor->parameters()[0] ?? null),
        );
    }

    /**
     * @param  class-string<AgentState>  $stateClass
     */
    private function build(string $stateClass, StartPayload $payload): AgentState
    {
        $start = self::startParameterOf($stateClass)->get();

        return Container::getInstance()->make($stateClass, [$start->name() => $payload]);
    }
}
