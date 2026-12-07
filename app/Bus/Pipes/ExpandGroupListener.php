<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Bus\Contracts\Pipe;
use App\Bus\ListenerDeclarationSet;
use App\Bus\ListenerOwnership;
use App\Support\Reflection\Reflector;
use PhpOption\Option;

/**
 * Wires a listener typed on a group of events, a base class or an interface, to every event of that group, so a new
 * event is received by joining the group, with no list of events to add it to.
 */
final readonly class ExpandGroupListener implements Pipe
{
    public function handle(ListenerDeclarationSet $declarations): ListenerDeclarationSet
    {
        $events = self::presentEvents($declarations);

        foreach (array_keys($events) as $type) {
            if (! Reflector::exists($type) || ! ListenerOwnership::isGroup($type)) {
                continue;
            }

            $listeners = $events[$type];
            unset($events[$type]);

            foreach ($declarations->ownership->eventsOf($type) as $event) {
                $unique = array_unique([...Option::fromArraysValue($events, $event)->getOrElse([]), ...$listeners]);
                $events[$event] = array_values($unique);
            }
        }

        return new ListenerDeclarationSet($events, $declarations->ownership);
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
}
