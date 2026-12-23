<?php

declare(strict_types=1);

namespace Tests\Fixtures\UniqueJobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A unique job whose lock never ends.
 */
final class CountShelvesOnce implements ShouldBeUnique, ShouldQueue
{
    public function handle(): void {}
}
