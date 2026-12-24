<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\MessageReactionEvent;
use Domain\Core\Inboxes\Enums\Reaction;

/**
 * An actor reacted to a message.
 */
final readonly class MessageReactionAdded implements MessageReactionEvent
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  string  $actorId  the actor that reacted
     * @param  Reaction  $reaction
     * @param  string  $writerId  the actor that wrote the message
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $actorId,
        public Reaction $reaction,
        public string $writerId,
    ) {}
}
