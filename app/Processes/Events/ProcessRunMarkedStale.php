<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A process run no longer matches what it was started for, for the reason given.
 *
 * @deprecated
 */
final readonly class ProcessRunMarkedStale implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public string $reason) {}
}
