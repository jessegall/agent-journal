<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * The runner reported that a background process started.
 */
final readonly class ProcessStarted implements ProcessEvent, ProcessLineEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
