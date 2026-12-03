<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * A host took a process run's start, so the run is running.
 */
final readonly class ProcessRunConsumed implements ProcessEvent, ProcessRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId) {}
}
