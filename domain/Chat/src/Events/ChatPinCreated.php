<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * Something was pinned at the top of a chat.
 */
final readonly class ChatPinCreated implements ChatPinEvent
{
    public function __construct(public string $inboxId, public string $pinId) {}
}
