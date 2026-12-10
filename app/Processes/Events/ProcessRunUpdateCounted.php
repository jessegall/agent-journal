<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A process run took the next number for a live update of one of its segments.
 *
 * @deprecated
 */
final readonly class ProcessRunUpdateCounted implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public int $sequence, public string $segmentRunId) {}
}
