<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A process run no longer shows a user how it ended.
 *
 * @deprecated
 */
final readonly class ProcessRunOutcomeUserRevoked implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
