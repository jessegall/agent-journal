<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run's process ended.
 */
final readonly class SegmentRunProcessFinished implements ProcessEvent, SegmentRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $segmentId,
    ) {}
}
