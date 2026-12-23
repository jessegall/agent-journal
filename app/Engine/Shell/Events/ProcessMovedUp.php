<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A queued process stands a place further in the line, as one before it left.
 */
final readonly class ProcessMovedUp implements ProcessEvent, ProcessLineEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
