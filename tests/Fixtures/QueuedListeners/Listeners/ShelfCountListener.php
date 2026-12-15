<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueuedListeners\Listeners;

use Illuminate\Contracts\Bus\Dispatcher;
use Tests\Fixtures\QueuedListeners\Jobs\CountShelves;

/**
 * A listener that queues the slow work as a job.
 */
final readonly class ShelfCountListener
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(object $event): void
    {
        $this->jobs->dispatch(new CountShelves());
    }
}
