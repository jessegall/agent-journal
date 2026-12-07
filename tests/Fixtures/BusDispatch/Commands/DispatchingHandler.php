<?php

declare(strict_types=1);

namespace Tests\Fixtures\BusDispatch\Commands;

use Illuminate\Contracts\Events\Dispatcher;
use stdClass;

/**
 * A handler that sends a fact through an injected dispatcher: found.
 */
final readonly class DispatchingHandler
{
    public function __construct(private Dispatcher $events) {}

    public function handle(): void
    {
        $this->events->dispatch(new stdClass());
    }
}
