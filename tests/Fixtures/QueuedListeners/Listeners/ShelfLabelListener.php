<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueuedListeners\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A listener that promises a queue it never gets.
 */
final class ShelfLabelListener implements ShouldQueue
{
    public function handle(object $event): void {}
}
