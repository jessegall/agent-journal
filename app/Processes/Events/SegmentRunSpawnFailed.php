<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run could not start its process.
 *
 * @deprecated
 */
final readonly class SegmentRunSpawnFailed implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $segmentId,
        public string $reason,
    ) {}
}
