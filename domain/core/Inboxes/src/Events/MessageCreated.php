<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message was written in an inbox.
 */
final readonly class MessageCreated implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public int $number,
        public string $writerId,
    ) {}
}
