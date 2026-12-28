<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Http\Health\HealthSummaryReader;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the owners the journal's health each time one of its alerts shows, ends or is kept quiet.
 */
#[DisplayOnly]
final readonly class HealthSummaryBroadcaster
{
    public function __construct(
        private HealthSummaryReader $health,
        private JournalOwners $owners,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the summary as it is now.
     */
    public function handle(): void
    {
        $this->events->dispatch(new HealthSummaryShown($this->owners->ids(), $this->health->read()));
    }
}
