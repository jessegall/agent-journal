<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A process run no longer shows a user how it ended.
 *
 * @deprecated
 */
final readonly class ProcessRunOutcomeUserRevoked implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
