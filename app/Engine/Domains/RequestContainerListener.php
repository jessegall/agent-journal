<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Container\Container;

/**
 * A listener class built when its event is raised, from the container of the request, task or tick that raised it.
 * Under Octane the dispatcher outlives each request, and the listener must get that request's scoped services, its
 * actor among them.
 */
final readonly class RequestContainerListener
{
    /**
     * @param  class-string  $listener
     */
    public function __construct(private string $listener) {}

    /**
     * Makes the listener and hands it the event.
     */
    public function __invoke(object $event): void
    {
        $listener = Container::getInstance()->make($this->listener);
        $listener->handle($event);
    }
}
