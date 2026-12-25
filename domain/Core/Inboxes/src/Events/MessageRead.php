<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\MessageCountEvent;

/**
 * An actor opened a message for the first time.
 */
final readonly class MessageRead implements MessageCountEvent, MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $readerId,
    ) {}
}
