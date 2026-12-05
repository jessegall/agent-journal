<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\SegmentRunEvent;

/**
 * A segment of a run started on its host.
 */
final readonly class SegmentRunStarted implements ProcessEvent, SegmentRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $segmentId,
        public string $host,
    ) {}
}
