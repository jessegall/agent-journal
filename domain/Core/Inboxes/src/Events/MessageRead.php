<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An actor opened a message for the first time.
 */
final readonly class MessageRead implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $readerId,
    ) {}
}
