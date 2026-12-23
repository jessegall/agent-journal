<?php

declare(strict_types=1);

namespace Tests\Fixtures\UniqueJobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A unique job whose lock ends after five minutes.
 */
abstract class ShelfJob implements ShouldBeUnique, ShouldQueue
{
    public int $uniqueFor = 300;
}
