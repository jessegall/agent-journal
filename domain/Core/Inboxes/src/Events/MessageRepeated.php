<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An agent's words came in again, and the message that says them already stands for them.
 */
final readonly class MessageRepeated implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $writerId,
    ) {}
}
