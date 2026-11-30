<?php

declare(strict_types=1);

namespace App\Events\Processes;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A run outlasted its agent's wait and goes on as the numbered output, which the agent reads by its number.
 */
final readonly class ProcessOutputNumbered implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public int $number) {}
}
