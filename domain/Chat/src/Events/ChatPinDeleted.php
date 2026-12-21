<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A pin at the top of a chat was closed.
 */
final readonly class ChatPinDeleted implements ChatPinEvent
{
    public function __construct(public string $inboxId, public string $pinId) {}
}
