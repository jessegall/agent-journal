<?php

declare(strict_types=1);

namespace App\Events\Processes;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A watched run's command started and named the process group it leads.
 */
final readonly class ProcessRunGroupRecorded implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
