<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Attributes\Listeners\Durable;
use App\Deprecated\Bus\Contracts\Events\DurableListener;
use App\Deprecated\States\Contracts\Events\RecordedChange;
use App\Deprecated\States\Engine\Enums\ListenerLane;
use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Container\Container;
use App\Deprecated\Bus\ListenerRegistry;

/**
 * The durable listeners of the installed domains: which of them take a recorded change, under which key, and the one
 * a delivery names by its key. A listener of a domain switched off takes nothing.
 *
 * @deprecated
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

            if ($this->hasAcceptingListener($listener, $event)) {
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
        if (! $this->isNameText($name)) {
            return null;
        }

        $listener = $this->container->make(explode('@', $name, 2)[0]);

        if ($this->isDurableListener($listener)) {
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

    /** @phpstan-assert-if-true string $name */
    private function isNameText(mixed $name): bool
    {
        return is_string($name);
    }

    /** @phpstan-assert-if-true DurableListener $listener */
    private function isDurableListener(mixed $listener): bool
    {
        return $listener instanceof DurableListener;
    }

    /** @phpstan-assert-if-true !=null $listener */
    private function hasAcceptingListener(
        DurableListener|null $listener,
        RecordedChange $event,
    ): bool {
        return $listener !== null && $listener->accepts($event);
    }
}
