<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A box for the messages between two agents came into a chat.
 */
final readonly class MessageBoxCreated implements MessageBoxEvent
{
    public function __construct(public string $inboxId) {}
}
