<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A watched run's command started and named the process group it leads.
 *
 * @deprecated
 */
final readonly class ProcessRunGroupRecorded implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
