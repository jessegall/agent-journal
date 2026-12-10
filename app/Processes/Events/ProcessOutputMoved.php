<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ProcessRunEvent;

/**
 * A numbered run outlasted its agent's wait and goes on in the background, where the agent reads it by its number.
 *
 * @deprecated
 */
final readonly class ProcessOutputMoved implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public int $number) {}
}
