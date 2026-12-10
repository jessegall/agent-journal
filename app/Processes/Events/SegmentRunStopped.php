<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run was stopped for the reason given.
 *
 * @deprecated
 */
final readonly class SegmentRunStopped implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $segmentId,
        public string $reason,
    ) {}
}
