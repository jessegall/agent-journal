<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A host took a process run's start, so the run is running.
 *
 * @deprecated
 */
final readonly class ProcessRunConsumed implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
