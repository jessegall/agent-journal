<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run was lost.
 *
 * @deprecated
 */
final readonly class SegmentRunLost implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $segmentId,
    ) {}
}
