<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message became unread again for an actor.
 */
final readonly class MessageReaderRemoved implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $readerId,
    ) {}
}
