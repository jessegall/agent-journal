<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A watched run's supervisor made the exec its command runs in.
 *
 * @deprecated
 */
final readonly class ProcessRunExecRecorded implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
