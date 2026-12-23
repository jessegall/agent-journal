<?php

declare(strict_types=1);

namespace Tests\Fixtures\UniqueJobs;

/**
 * A unique job that takes the end of its lock from its parent.
 */
final class LabelShelves extends ShelfJob
{
    public function handle(): void {}
}
