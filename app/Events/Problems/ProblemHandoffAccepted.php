<?php

declare(strict_types=1);

namespace App\Events\Problems;

use App\Contracts\Events\Event;

/**
 * A problem was handed to an agent's chat: its message goes out once the handoff commits, as a message numbers itself
 * in a transaction of its own.
 */
final readonly class ProblemHandoffAccepted implements Event
{
    public function __construct(
        public string $problemId,
        public string $inboxId,
        public string $text,
    ) {}
}
