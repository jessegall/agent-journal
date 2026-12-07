<?php

declare(strict_types=1);

namespace Tests\Fixtures\BusDispatch\Listeners;

use stdClass;

/**
 * A listener that sends a fact with event(): found.
 */
final readonly class RaiseFactListener
{
    public function handle(): void
    {
        event(new stdClass());
    }
}
