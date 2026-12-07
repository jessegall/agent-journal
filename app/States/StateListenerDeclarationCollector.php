<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\ListenerOwnership;
use App\States\Contracts\Events\Event;
use App\States\Declarations\BehaviourTypeRegistry;
use App\States\Declarations\StateEventDeclaration;
use App\States\Declarations\StateEventRegistry;
use App\States\Declarations\StateMethod;
use App\States\Declarations\StateMethodRegistry;
use App\States\StateCatalog\StateTypeRegistry;
use App\States\StateLoading\RegisteredStateType;
use App\Support\Reflection\Contracts\ReflectorFactory;

/**
 * Collects state listeners from the registered state types and checks the owners of their methods and source files.
 */
final readonly class StateListenerDeclarationCollector
{
    public function __construct(
        private ListenerOwnership $ownership,
        private ReflectorFactory $reflectors,
        private BehaviourTypeRegistry $behaviours,
    ) {}

    public function declarations(StateTypeRegistry $types, StateMethodRegistry $methods): StateEventRegistry
    {
        $declarations = [];

        foreach ($types->types() as $type) {
            $declarations = array_replace($declarations, $this->declarationsOf($type, $methods));
        }

        return new StateEventRegistry(array_values($declarations));
    }

    private function ownerOf(string $event, StateMethod $method, RegisteredStateType $type): string
    {
        $listener = $method->stateClass.'@'.$method->name;
        $listenerDomain = $this->ownership->stateDomain($method->stateClass, $listener, $event);
        $declaring = $this->ownership->stateDomain($method->declaringClass, $listener, $event);

        if ($this->isDeclaredOutsideListenerDomain($declaring, $listenerDomain)) {
            $this->ownership->assertOwnership($event, $listener, $method->name, $declaring);
        }

        $file = $this->reflectors->make($method->stateClass)->method($method->name)->fileName();
        $source = $this->ownership->stateSource($file, $listener, $event);

        if ($this->hasDifferentListenerDomain($source, $listenerDomain, $declaring)) {
            $this->ownership->assertOwnership($event, $listener, $method->name, $source);
        }

        $this->ownership->assertOwnership($event, $listener, $method->name, $listenerDomain);

        $stateDomain = $this->ownership->stateDomain($type->stateClass, $listener, $event);

        if ($this->listensAcrossDomains($stateDomain, $listenerDomain)) {
            $this->ownership->assertOwnership($event, $listener, $method->name, $stateDomain);
        }

        return $listenerDomain->name ?? ListenerOwnership::CORE;
    }

    /**
     * @param  class-string<Event>  $received
     * @return list<class-string<Event>>
     */
    private function events(string $received): array
    {
        if (! ListenerOwnership::isGroup($received)) {
            return [$received];
        }

        return $this->ownership->eventsOf($received);
    }

    /** @return array<string, StateEventDeclaration> */
    private function declarationsOf(RegisteredStateType $type, StateMethodRegistry $methods): array
    {
        $declarations = [];

        $receivers = [
            $type->stateClass,
            ...$this->behaviours->of($type->stateClass),
        ];

        foreach ($receivers as $receiver) {
            foreach ($methods->eventsOf($receiver) as $received => $method) {
                foreach ($this->events($received) as $event) {
                    $owner = $this->ownerOf($event, $method, $type);
                    $declaration = new StateEventDeclaration($event, $method, $owner, $type->key);
                    $declarations[$declaration->cacheEntry()] = $declaration;
                }
            }
        }

        return $declarations;
    }

    private function isDeclaredOutsideListenerDomain(
        \App\Domains\DomainEntry|null $declaring = null,
        \App\Domains\DomainEntry|null $listenerDomain = null,
    ): bool
    {
        return $declaring !== $listenerDomain;
    }

    private function listensAcrossDomains(
        \App\Domains\DomainEntry|null $stateDomain = null,
        \App\Domains\DomainEntry|null $listenerDomain = null,
    ): bool
    {
        return $stateDomain !== $listenerDomain;
    }

    private function hasDifferentListenerDomain(
        \App\Domains\DomainEntry|null $source = null,
        \App\Domains\DomainEntry|null $listenerDomain = null,
        \App\Domains\DomainEntry|null $declaring = null,
    ): bool
    {
        return $source !== $listenerDomain && $source !== $declaring;
    }
}
