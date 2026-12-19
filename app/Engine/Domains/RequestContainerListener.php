<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Bus\Contracts\DisplayDelivery;
use Closure;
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
     */
    private function __construct(private string $listener) {}

    /**
     * The closure the dispatcher keeps for a listener class.
     *
     * @param  class-string  $listener
     * @return Closure
     */
    public static function for(string $listener): Closure
    {
        return new self($listener)->handle(...);
    }

    /**
     * Hands the event to the listener; a display-only listener that fails leaves the work it describes going on.
     */
    public function handle(object $event): void
    {
        $displays = Container::getInstance()->make(DisplayDelivery::class);

        $displays->attempt($this->listener, fn () => $this->deliver($event));
    }

    /**
     * Makes the listener and hands it the event.
     */
    private function deliver(object $event): void
    {
        $listener = Container::getInstance()->make($this->listener);

        $listener->handle($event);
    }
}
