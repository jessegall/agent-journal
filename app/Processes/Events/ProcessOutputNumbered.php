<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Actors\ActorReference;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * A run was given its output number, which the agent reads it by; it may still run in the agent's foreground.
 *
 * @deprecated
 */
final readonly class ProcessOutputNumbered implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public int $number, public ActorReference $owner) {}
}
