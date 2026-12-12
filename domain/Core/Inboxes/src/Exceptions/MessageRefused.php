<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a message is refused.
 */
final class MessageRefused extends DomainRefusal
{
    /**
     * The refusal for an actor who did not write the message.
     */
    public static function notWriter(string $messageId, string $actorId): self
    {
        return new self('message.not_writer', "Actor {$actorId} did not write message {$messageId}, so it cannot change it.");
    }
}
