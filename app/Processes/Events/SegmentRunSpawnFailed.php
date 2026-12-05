<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run could not start its process.
 */
final readonly class SegmentRunSpawnFailed implements ProcessEvent, SegmentRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $segmentId,
        public string $reason,
    ) {}
}
