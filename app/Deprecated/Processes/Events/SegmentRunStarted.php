<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\SegmentRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A segment of a run started on its host.
 *
 * @deprecated
 */
final readonly class SegmentRunStarted implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $segmentId,
        public string $host,
    ) {}
}
