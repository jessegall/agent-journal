<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Bus\ListenerOwnership;
use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Declarations\BehaviourTypeRegistry;
use App\Deprecated\States\Declarations\StateEventDeclaration;
use App\Deprecated\States\Declarations\StateEventRegistry;
use App\Deprecated\States\Declarations\StateMethod;
use App\Deprecated\States\Declarations\StateMethodRegistry;
use App\Deprecated\States\StateCatalog\StateTypeRegistry;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Engine\Reflection\Contracts\ReflectorFactory;

/**
 * Collects state listeners from the registered state types and checks the owners of their methods and source files.
 *
 * @deprecated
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
        DomainEntry|null $declaring = null,
        DomainEntry|null $domain = null,
    ): bool {
        return $declaring !== $domain;
    }

    private function listensAcrossDomains(
        DomainEntry|null $stateDomain = null,
        DomainEntry|null $listenerDomain = null,
    ): bool {
        return $stateDomain !== $listenerDomain;
    }

    private function hasDifferentListenerDomain(
        DomainEntry|null $source = null,
        DomainEntry|null $domain = null,
        DomainEntry|null $declaring = null,
    ): bool {
        return $source !== $domain && $source !== $declaring;
    }
}
