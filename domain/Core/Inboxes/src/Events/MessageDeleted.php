<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message was removed.
 */
final readonly class MessageDeleted implements MessageContentEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
    ) {}
}
