<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A host took a process run's start, so the run is running.
 *
 * @deprecated
 */
final readonly class ProcessRunConsumed implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
