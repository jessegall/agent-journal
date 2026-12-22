<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message was changed.
 */
final readonly class MessageUpdated implements MessageContentEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $writerId,
    ) {}
}
