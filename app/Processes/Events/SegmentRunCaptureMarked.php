<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\SegmentRunEvent;
use App\Processes\Enums\CaptureStatus;

/**
 * A segment of a run's capture took the state given.
 */
final readonly class SegmentRunCaptureMarked implements ProcessEvent, SegmentRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $segmentId,
        public CaptureStatus $status,
    ) {}
}
