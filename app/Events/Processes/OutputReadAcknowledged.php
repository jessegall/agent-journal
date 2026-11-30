<?php

declare(strict_types=1);

namespace App\Events\Processes;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * The actor who runs a command read its output, so the result it was told of has reached it.
 */
final readonly class OutputReadAcknowledged implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
