<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\SegmentRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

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
