<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run stored a piece of its output and committed its row, so a reader may read up to the piece's end.
 */
final readonly class SegmentRunCaptured implements ProcessEvent, SegmentRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $segmentId,
        public string $stream,
        public int $offset,
        public int $length,
    ) {}
}
