<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * Someone opened what is pinned at the top of a chat.
 */
final readonly class ChatPinOpened implements ChatPinEvent
{
    public function __construct(public string $inboxId, public string $pinId) {}
}
