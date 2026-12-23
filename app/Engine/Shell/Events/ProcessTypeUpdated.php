<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * An agent said that a process it started is something else than it named at the start, such as a server.
 */
final readonly class ProcessTypeUpdated implements ProcessEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
