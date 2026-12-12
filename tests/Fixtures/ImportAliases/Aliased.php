<?php

declare(strict_types=1);

namespace Tests\Fixtures\ImportAliases;

use Illuminate\Support\Collection;
use Illuminate\Contracts\Bus\Dispatcher as BaseDispatcher;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Tests\Fixtures\ImportAliases\Contracts\Greeting as GreetingContract;

/**
 * Sends greetings through the bus and the events.
 */
final class Aliased implements GreetingContract
{
    public function __construct(private BaseDispatcher $bus, private EventDispatcher $events) {}

    /**
     * The greetings, each sent once.
     *
     * @param  Collection<int, string>  $greetings
     * @return EventDispatcher
     */
    public function sent(Collection $greetings): EventDispatcher
    {
        $this->bus->dispatch($greetings);

        return $this->events;
    }
}
