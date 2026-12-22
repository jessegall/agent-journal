<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message was removed.
 */
use Domain\Core\Inboxes\Contracts\MessageContentEvent;

final readonly class MessageDeleted implements MessageContentEvent, MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
    ) {}
}
