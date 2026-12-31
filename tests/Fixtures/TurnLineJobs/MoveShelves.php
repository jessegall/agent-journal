<?php

declare(strict_types=1);

namespace Tests\Fixtures\TurnLineJobs;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends a job to the line of the turns by its name.
 */
final class MoveShelves
{
    public function move(Dispatcher $jobs, SortShelves $job): void
    {
        $jobs->dispatch($job->onConnection('turns'));
    }
}
