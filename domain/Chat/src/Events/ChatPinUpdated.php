<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * What was pinned at the top of a chat was pinned there again, with new words.
 */
final readonly class ChatPinUpdated implements ChatPinEvent
{
    public function __construct(public string $inboxId, public string $pinId) {}
}
