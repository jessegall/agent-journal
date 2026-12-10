<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\ListenerDeclarationSet;
use App\Deprecated\Bus\ListenerOwnership;
use App\Engine\Reflection\Reflector;
use PhpOption\Option;

/**
 * Wires a listener typed on a group of events, a base class or an interface, to every event of that group, so a new
 * event is received by joining the group, with no list of events to add it to.
 *
 * @deprecated
 */
final readonly class ExpandGroupListener implements Pipe
{
    public function handle(ListenerDeclarationSet $declarations): ListenerDeclarationSet
    {
        $events = self::presentEvents($declarations);
        $expanded = $this->expand($events, $declarations->ownership);

        return new ListenerDeclarationSet($expanded, $declarations->ownership);
    }

    /**
     * @param  array<string, list<string>>  $events
     * @return array<string, list<string>>
     */
    private function expand(array $events, ListenerOwnership $ownership): array
    {
        foreach (array_keys($events) as $type) {
            if ($this->hasUnknownListenerGroup($type)) {
                continue;
            }

            $listeners = $events[$type];
            unset($events[$type]);

            foreach ($ownership->eventsOf($type) as $event) {
                $unique = array_unique([...Option::fromArraysValue($events, $event)->getOrElse([]), ...$listeners]);
                $events[$event] = array_values($unique);
            }
        }

        return $events;
    }

    /** @return array<string, list<string>> */
    private static function presentEvents(ListenerDeclarationSet $declarations): array
    {
        $present = [];

        foreach ($declarations->events as $event => $listeners) {
            foreach ($listeners as $listener) {
                if (! $declarations->ownership->isOptionalEventMissing($event, $listener)) {
                    $present[$event][] = $listener;
                }
            }
        }

        return $present;
    }

    /** @phpstan-assert-if-false =class-string $type */
    private function hasUnknownListenerGroup(string $type): bool
    {
        return ! Reflector::exists($type) || ! ListenerOwnership::isGroup($type);
    }
}
