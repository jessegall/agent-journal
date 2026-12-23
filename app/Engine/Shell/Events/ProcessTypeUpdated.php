<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * The type of a running process changed, such as to a server.
 */
final readonly class ProcessTypeUpdated implements ProcessEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
