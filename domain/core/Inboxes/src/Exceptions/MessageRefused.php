<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a message is refused; it has a refusal code.
 */
final class MessageRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for an actor who did not write the message.
     */
    public static function notWriter(string $messageId, string $actorId): self
    {
        return new self('message.not_writer', "Actor {$actorId} did not write message {$messageId}, so it cannot change it.");
    }
}
