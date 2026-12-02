<?php

declare(strict_types=1);

namespace App\Events\Processes;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A watched run's supervisor made the exec its command runs in.
 */
final readonly class ProcessRunExecRecorded implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
