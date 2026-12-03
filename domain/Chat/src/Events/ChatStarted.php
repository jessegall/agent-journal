<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A chat was started, with or without a first message; a first message goes out once the open commits, as a message
 * numbers itself in a transaction of its own.
 */
final readonly class ChatStarted implements ChatEvent
{
    public function __construct(public string $inboxId, public string|null $firstMessage = null) {}
}
