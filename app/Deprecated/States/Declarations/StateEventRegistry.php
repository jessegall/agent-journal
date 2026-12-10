<?php

declare(strict_types=1);

namespace App\Deprecated\States\Declarations;

use App\Deprecated\States\Contracts\Events\Event;
use PhpOption\Option;
use App\Deprecated\States\Declarations\StateMethod;
use App\Deprecated\States\Declarations\StateEventDeclaration;

/**
 * The checked subscriptions of all installed states.
 *
 * @deprecated
 */
final readonly class StateEventRegistry
{
    /**
     * @var array<class-string<Event>, array<string, StateEventDeclaration>>
     */
    private array $byEvent;

    /**
     * @param  list<StateEventDeclaration>  $declarations
     */
    public function __construct(array $declarations)
    {
        $byEvent = [];

        foreach ($declarations as $declaration) {
            $byEvent[$declaration->event][$declaration->cacheEntry()] = $declaration;
        }

        $this->byEvent = $byEvent;
    }

    /**
     * @param  list<StateEventDeclaration>  $declarations
     */
    public function with(array $declarations): self
    {
        $before = array_map(array_values(...), $this->byEvent);

        $events = array_values($before);
        $existing = array_merge([], ...$events);

        return new self([...$existing, ...$declarations]);
    }

    public function contains(Event $event, string $stateType, StateMethod $method): bool
    {
        $listeners = Option::fromArraysValue($this->byEvent, $event::class)->getOrElse([]);

        return array_any(
            $listeners,
            fn (StateEventDeclaration $listener) => $listener->stateType === $stateType && $listener->method == $method,
        );
    }

    /**
     * @return list<string>
     */
    public function nativeTypesFor(Event $event): array
    {
        $listeners = Option::fromArraysValue($this->byEvent, $event::class)->getOrElse([]);
        $types = [];

        foreach ($listeners as $listener) {
            if ($this->isConcreteEventMethod($listener)) {
                $types[$listener->stateType] = true;
            }
        }

        return array_keys($types);
    }

    public function hasNativeListener(Event $event): bool
    {
        $listeners = Option::fromArraysValue($this->byEvent, $event::class)->getOrElse([]);

        return array_any($listeners, fn (StateEventDeclaration $listener) => $listener->method->name !== 'handleFact');
    }

    public function hasScriptListener(Event $event): bool
    {
        $listeners = Option::fromArraysValue($this->byEvent, $event::class)->getOrElse([]);

        return array_any($listeners, fn (StateEventDeclaration $listener) => $listener->method->name === 'handleFact');
    }

    /**
     * @return list<class-string<Event>>
     */
    public function eventClasses(): array
    {
        return array_keys($this->byEvent);
    }

    /**
     * @return list<string>
     */
    public function cacheEntries(): array
    {
        $eventCacheEntries = [];

        foreach ($this->byEvent as $declarations) {
            foreach ($declarations as $declaration) {
                $eventCacheEntries[] = $declaration->cacheEntry();
            }
        }

        sort($eventCacheEntries);

        return $eventCacheEntries;
    }

    private function isConcreteEventMethod(StateEventDeclaration $listener): bool
    {
        return $listener->method->name !== 'handleFact';
    }
}
