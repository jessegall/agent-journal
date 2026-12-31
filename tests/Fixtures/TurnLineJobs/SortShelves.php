<?php

declare(strict_types=1);

namespace Tests\Fixtures\TurnLineJobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Connection;

/**
 * A job on a line of its own.
 */
#[Connection('long')]
final class SortShelves implements ShouldQueue
{
    use Queueable;
}
