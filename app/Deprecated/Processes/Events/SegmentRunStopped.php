<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\SegmentRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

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
