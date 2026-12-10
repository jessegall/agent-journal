<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * The actor who runs a command read its output at this version of its result, so that version has reached it; 0 is a
 * read before any result.
 *
 * @deprecated
 */
final readonly class OutputReadAcknowledged implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public int $readVersion) {}
}
