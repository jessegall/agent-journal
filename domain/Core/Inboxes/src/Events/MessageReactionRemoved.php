<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\MessageReactionEvent;
use Domain\Core\Inboxes\Enums\Reaction;

/**
 * An actor took back a reaction to a message.
 */
final readonly class MessageReactionRemoved implements MessageReactionEvent
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $actorId,
        public Reaction $reaction,
    ) {}
}
