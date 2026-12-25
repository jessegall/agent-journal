<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\MessageCountEvent;

/**
 * A message became unread again for an actor.
 */
final readonly class MessageReaderRemoved implements MessageCountEvent, MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $readerId,
    ) {}
}
