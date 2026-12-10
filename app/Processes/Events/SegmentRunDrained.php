<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run finished draining its output.
 *
 * @deprecated
 */
final readonly class SegmentRunDrained implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $segmentId,
    ) {}
}
