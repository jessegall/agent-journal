<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Attributes\Listeners\Durable;
use App\Bus\Contracts\Events\DurableListener;
use App\States\Contracts\Events\RecordedChange;
use App\States\Engine\Enums\ListenerLane;
use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Container\Container;

/**
 * The durable listeners of the installed domains: which of them take a recorded change, under which key, and the one
 * a delivery names by its key. A listener of a domain switched off takes nothing.
 */
final readonly class DurableSubscriberRegistry
{
    public function __construct(private ListenerRegistry $listeners, private Container $container) {}

    /**
     * The keys of the durable listeners that take this change.
     *
     * @return list<string>
     */
    public function keysTaking(RecordedChange $event): array
    {
        $keys = [];

        foreach ($this->listeners->availableListenersOf($event::class, ListenerLane::Durable) as $name) {
            $listener = $this->durableListenerNamed($name);

            if ($listener !== null && $listener->accepts($event)) {
                $keys[] = self::keyOf($listener::class);
            }
        }

        return $keys;
    }

    /**
     * The available durable listener of the key, or none when no installed domain declares it now.
     */
    public function listenerOf(string $key): DurableListener|null
    {
        $events = array_keys($this->listeners->byEvent(ListenerLane::Durable));
        $namesByEvent = array_map($this->availableNamesOf(...), $events);
        $names = array_merge([], ...$namesByEvent);
        $declared = array_map($this->durableListenerNamed(...), $names);
        $listeners = array_filter($declared);

        return array_find($listeners, fn (DurableListener $listener) => self::keyOf($listener::class) === $key);
    }

    /**
     * @return list<string|callable(object): mixed>
     */
    private function availableNamesOf(string $event): array
    {
        return $this->listeners->availableListenersOf($event, ListenerLane::Durable);
    }

    /**
     * @param  string|callable(object): mixed  $name
     */
    private function durableListenerNamed(mixed $name): DurableListener|null
    {
        if (! is_string($name)) {
            return null;
        }

        $listener = $this->container->make(explode('@', $name, 2)[0]);

        if ($listener instanceof DurableListener) {
            return $listener;
        }

        return null;
    }

    /**
     * @param  class-string  $class
     */
    private static function keyOf(string $class): string
    {
        return Reflector::of($class)->attribute(Durable::class)->key;
    }
}
