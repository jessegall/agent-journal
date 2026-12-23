<?php

declare(strict_types=1);

namespace Tests\Fixtures\UniqueJobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\UniqueFor;

/**
 * A unique job that names the end of its lock in an attribute.
 */
#[UniqueFor(60)]
final class DustShelves implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    public function handle(): void {}
}
