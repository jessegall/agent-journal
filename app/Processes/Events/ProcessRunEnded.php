<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A process run's supervisor reported its end, so it is no longer running.
 *
 * @deprecated
 */
final readonly class ProcessRunEnded implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
