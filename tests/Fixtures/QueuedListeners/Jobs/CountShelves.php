<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueuedListeners\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A job that runs on the queue.
 */
final class CountShelves implements ShouldQueue
{
    public function handle(): void {}
}
