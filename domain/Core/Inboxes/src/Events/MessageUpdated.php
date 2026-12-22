<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message was changed.
 */
use Domain\Core\Inboxes\Contracts\MessageContentEvent;

final readonly class MessageUpdated implements MessageContentEvent, MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $writerId,
    ) {}
}
