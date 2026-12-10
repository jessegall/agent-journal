<?php

declare(strict_types=1);

namespace Domain\Inboxes\Exceptions;

use RuntimeException;

/**
 * A message refused a change, with the refusal code a caller answers by.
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
