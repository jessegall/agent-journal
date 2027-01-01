<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reaches Git through a class it is given, on the line that delivers messages.
 */
final class CloneShelves implements ShouldQueue
{
    public function handle(ShelfGitRunner $git): void {}
}
