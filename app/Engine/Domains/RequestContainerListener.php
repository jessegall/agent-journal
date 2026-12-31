<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Bus\DeferredDisplays;
use Illuminate\Container\Container;

/**
 * A listener class built when its event is raised, from the container of the request, job or tick that raised it.
 * Under Octane the dispatcher outlives each request, and the listener must get that request's scoped services, its
 * actor among them.
 */
final readonly class RequestContainerListener
{
    /**
     * @param  class-string  $listener
     * @param  string  $method  the one that takes the event
     */
    private function __construct(public string $listener, private string $method) {}

    /**
     * What the dispatcher keeps for a listener class.
     *
     * @param  class-string  $listener
     * @param  string  $method
     * @return array{self, string}
     */
    public static function for(string $listener, string $method = 'handle'): array
    {
        return [new self($listener, $method), 'handle'];
    }

    /**
     * Hands the event to the listener; a display-only listener that fails leaves the work it describes going on. One of a
     * request that answers first runs after the answer, and one that shows how something stands after the last event.
     */
    public function handle(object $event): void
    {
        $container = Container::getInstance();
        $displays = $container->make(DisplayDelivery::class);
        $held = $container->make(DeferredDisplays::class);
        $deliver = $displays->attempt($this->listener, $this->deliver($event, ...), ...);

        if ($held->isGathered($this->listener)) {
            $held->holdNewest($this->listener, $event, $deliver);

            return;
        }

        if ($held->isHeld($this->listener, $event)) {
            $held->hold($deliver);

            return;
        }

        $deliver();
    }

    /**
     * Makes the listener and hands it the event.
     */
    private function deliver(object $event): void
    {
        $listener = Container::getInstance()->make($this->listener);

        $listener->{$this->method}($event);
    }
}
