<?php

declare(strict_types=1);

namespace Domain\Inboxes\Events;

use Domain\Inboxes\Enums\Reaction;

/**
 * An actor took back a reaction to a message.
 */
final readonly class MessageReactionRemoved implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $actorId,
        public Reaction $reaction,
    ) {}
}
