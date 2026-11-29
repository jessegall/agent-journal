<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Contracts\Events\Event;

/**
 * The owner had a new conversation's failed first message sent again; it goes out once that commits, under the same
 * request key as its first attempt, so it is never sent twice.
 */
final readonly class FirstMessageRetried implements Event
{
    public function __construct(
        public string $agentId,
        public string $inboxId,
        public string $firstMessage,
    ) {}
}
