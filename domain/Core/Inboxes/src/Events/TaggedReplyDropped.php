<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An answer given with the reply command was not written, because its writer had already replied to the message.
 */
final readonly class TaggedReplyDropped implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public int $messageNumber,
        public string $writerId,
    ) {}
}
