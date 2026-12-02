<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Events\PageChanged;
use Illuminate\Support\Facades\Event;

/**
 * The owner as the current actor, with the page changes the work raises caught for the test to read.
 */
trait WatchesPageChanges
{
    protected function setUpWatchesPageChanges(): void
    {
        $this->journal->owner();
        Event::fake([PageChanged::class]);
    }
}
