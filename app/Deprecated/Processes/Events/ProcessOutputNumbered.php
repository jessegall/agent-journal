<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A run was given its output number, which the agent reads it by; it may still run in the agent's foreground.
 *
 * @deprecated
 */
final readonly class ProcessOutputNumbered implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public int $number, public ActorReference $owner) {}
}
