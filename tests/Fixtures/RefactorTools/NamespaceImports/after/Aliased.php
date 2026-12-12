<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NamespaceImports;

use Illuminate\Support\Collection;
use Illuminate\Contracts\Bus;
use Illuminate\Contracts\Events;

/**
 * Sends greetings through the bus and the events.
 */
final class Aliased implements Contracts\Greeting
{
    public function __construct(private Bus\Dispatcher $bus, private Events\Dispatcher $events) {}

    /**
     * The greetings, each sent once.
     *
     * @param  Collection<int, string>  $greetings
     * @return Events\Dispatcher
     */
    public function sent(Collection $greetings): Events\Dispatcher
    {
        $this->bus->dispatch($greetings);

        return $this->events;
    }
}
