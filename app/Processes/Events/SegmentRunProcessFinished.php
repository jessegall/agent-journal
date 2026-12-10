<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run's process ended.
 *
 * @deprecated
 */
final readonly class SegmentRunProcessFinished implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $segmentId,
    ) {}
}
