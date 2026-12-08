<?php

declare(strict_types=1);

namespace App\Processes\Dtos\Support;

use App\Processes\Dtos\SegmentKey;

/**
 * The segment of a run a caller asks about, by the run's id and the segment's key.
 */
final readonly class RunSegmentSelection
{
    public function __construct(public string $runId, public SegmentKey $segment) {}
}
