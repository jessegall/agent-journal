<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\ListenerOwnership;
use App\States\Contracts\Events\Event;
use App\States\Declarations\StateEventDeclaration;
use App\States\Declarations\StateEvents;
use App\States\Declarations\StateMethod;
use App\States\Declarations\StateMethods;
use App\States\StateCatalog\StateTypeRegistry;
use App\Support\Reflection\Contracts\ReflectorFactory;

/**
 * Collects state listeners from the registered state types and checks the owners of their methods and source files.
 */
final readonly class StateListenerDeclarations
{
    public function __construct(private ListenerOwnership $ownership, private ReflectorFactory $reflectors) {}

    public function declarations(StateTypeRegistry $types, StateMethods $methods): StateEvents
    {
        $declarations = [];

        foreach ($types->types() as $type) {
            foreach ($methods->eventsOf($type->stateClass) as $received => $method) {
                $events = $this->events($received);

                foreach ($events as $event) {
                    $declaration = new StateEventDeclaration($event, $method, $this->ownerOf($event, $method));
                    $declarations[$declaration->cacheEntry()] = $declaration;
                }
            }
        }

        return new StateEvents(array_values($declarations));
    }

    public function ownerOf(string $event, StateMethod $method): string
    {
        $listener = $method->stateClass.'@'.$method->name;
        $listenerDomain = $this->ownership->stateDomain($method->stateClass, $listener, $event);
        $declaring = $this->ownership->stateDomain($method->declaringClass, $listener, $event);

        if ($declaring !== $listenerDomain) {
            $this->ownership->assertOwnership($event, $listener, $method->name, $declaring);
        }

        $file = $this->reflectors->make($method->stateClass)->method($method->name)->fileName();
        $source = $this->ownership->stateSource($file, $listener, $event);

        if ($source !== $listenerDomain && $source !== $declaring) {
            $this->ownership->assertOwnership($event, $listener, $method->name, $source);
        }

        $this->ownership->assertOwnership($event, $listener, $method->name, $listenerDomain);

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
}
