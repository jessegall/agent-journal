<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Models\SegmentRun;
use App\Processes\RunUpdates;

/**
 * A committed chunk changes its segment's activity view: the pages that show the run get a live update, at most one a
 * second.
 */
#[InCommandTransaction]
final readonly class RefreshRunActivity implements Listener
{
    public function __construct(private RunUpdates $updates) {}

    public function handle(OutputChunkCommitted $committed): void
    {
        $segment = SegmentRun::query()->whereKey($committed->segmentRunId)->first();

        if ($segment !== null) {
            $this->updates->progressed($segment);
        }
    }
}
