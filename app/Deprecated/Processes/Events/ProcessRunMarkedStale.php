<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A process run no longer matches what it was started for, for the reason given.
 *
 * @deprecated
 */
final readonly class ProcessRunMarkedStale implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public string $reason) {}
}
