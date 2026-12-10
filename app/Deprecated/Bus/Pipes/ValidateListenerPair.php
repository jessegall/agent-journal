<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Exceptions\InvalidListener;
use App\Deprecated\Bus\ListenerDeclarationSet;
use App\Deprecated\Bus\ListenerOwnership;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Engine\Reflection\Enums\TypeShape;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use PhpOption\Option;

/**
 * Checks each listener declaration against its callable, concrete event and owner.
 *
 * @deprecated
 */
final readonly class ValidateListenerPair implements Pipe
{
    public function handle(ListenerDeclarationSet $declarations): ListenerDeclarationSet
    {
        $checked = [];

        foreach ($declarations->events as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($declarations->ownership->isOptionalEventMissing($event, $listener)) {
                    continue;
                }

                $this->assertPair($declarations->ownership, $event, $listener);
                $checked[$event][] = $listener;
            }
        }

        return new ListenerDeclarationSet(
            $checked,
            $declarations->ownership,
            $declarations->inCommandTransaction,
            $declarations->durable,
        );
    }

    private function assertPair(ListenerOwnership $ownership, string $event, string $listener): void
    {
        [$class, $method] = array_pad(explode('@', $listener, 2), 2, 'handle');

        $listenerType = Reflector::find($class);

        if ($listenerType->filter(fn (Reflector $type) => $type->isSubclassOf(AgentState::class))->isDefined()) {
            throw InvalidListener::stateRegisteredByHand($listener, $event);
        }

        $handler = $listenerType->filter(fn (Reflector $type) => $type->isClass() && $type->hasMethod($method));

        if ($this->hasInvalidListenerArgument($handler, $method, $event)) {
            throw InvalidListener::staleCache($listener, $event);
        }

        $isConcreteEvent = Reflector::find($event)
            ->filter(fn (Reflector $type) => $type->isSubclassOf(Event::class) && $type->not()->isAbstract())
            ->isDefined();

        if (! $isConcreteEvent) {
            throw InvalidListener::notAConcreteEvent($listener, $event);
        }

        $listenerDomain = $ownership->listenerDomain($handler->get()->name(), $listener, $event);
        $ownership->assertOwnership($event, $listener, $method, $listenerDomain);
    }

    private function doesFirstParameterAccept(ReflectedMethod $method, string $event): bool
    {
        $parameters = $method->parameters();

        if ($this->hasNoTypedParameter($parameters)) {
            return false;
        }

        $type = $parameters[0]->type()->get();
        $arms = $type->shape === TypeShape::Union ? $type->members : [$type];

        return array_any(
            $arms,
            fn (DeclaredType $arm) => $arm->isNamed()
                && Reflector::exists($arm->name())
                && Reflector::factory()->is($event, $arm->name()),
        );
    }

    /**
     * @param  \PhpOption\Option<*>  $handler
     */
    private function hasInvalidListenerArgument(Option $handler, string $method, string $event): bool
    {
        return $handler->isEmpty() || ! $this->doesFirstParameterAccept($handler->get()->method($method), $event);
    }

    /**
     * @param  array<array-key, mixed>  $parameters
     *
     * @phpstan-assert-if-false !=array{} $parameters
     */
    private function hasNoTypedParameter(array $parameters): bool
    {
        return $parameters === [] || $parameters[0]->type()->isEmpty();
    }
}
