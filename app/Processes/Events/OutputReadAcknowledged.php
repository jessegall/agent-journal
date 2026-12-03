<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * The actor who runs a command read its output at this version of its result, so that version has reached it; 0 is a
 * read before any result.
 */
final readonly class OutputReadAcknowledged implements ProcessEvent, ProcessRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId, public int $readVersion) {}
}
