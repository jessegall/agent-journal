<?php

declare(strict_types=1);

namespace App\Problems\Events;

/**
 * A problem was handed to an agent's conversation: its message goes out once the handoff commits, as a message numbers itself
 * in a transaction of its own.
 */
final readonly class ProblemHandoffAccepted implements ProblemEvent
{
    public function __construct(
        public string $problemId,
        public string $inboxId,
        public string $text,
    ) {}
}
