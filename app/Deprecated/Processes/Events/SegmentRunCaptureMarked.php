<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\SegmentRunEvent;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A segment of a run's capture took the state given.
 *
 * @deprecated
 */
final readonly class SegmentRunCaptureMarked implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $segmentId,
        public CaptureStatus $status,
    ) {}
}
