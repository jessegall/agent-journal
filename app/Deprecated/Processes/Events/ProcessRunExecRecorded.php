<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A watched run's supervisor made the exec its command runs in.
 *
 * @deprecated
 */
final readonly class ProcessRunExecRecorded implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
