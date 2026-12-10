<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A process run was stopped before it ended, for the reason given.
 *
 * @deprecated
 */
final readonly class ProcessRunStopped implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public string $reason) {}
}
