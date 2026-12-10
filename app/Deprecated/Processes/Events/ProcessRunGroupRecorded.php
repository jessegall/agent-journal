<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A watched run's command started and named the process group it leads.
 *
 * @deprecated
 */
final readonly class ProcessRunGroupRecorded implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
