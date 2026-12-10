<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\SegmentRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A segment of a run stored a piece of its output and committed its row, so a reader may read up to the piece's end.
 *
 * @deprecated
 */
final readonly class SegmentRunCaptured implements ProcessEvent, SegmentRunEvent
{
    public function __construct(
        public string $runId,
        public string $segmentId,
        public string $stream,
        public int $offset,
        public int $length,
    ) {}
}
