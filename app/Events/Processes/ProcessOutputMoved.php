<?php

declare(strict_types=1);

namespace App\Events\Processes;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A numbered run outlasted its agent's wait and goes on in the background, where the agent reads it by its number.
 */
final readonly class ProcessOutputMoved implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public int $number) {}
}
