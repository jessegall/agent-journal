<?php

declare(strict_types=1);

namespace Domain\Inboxes\Exceptions;

use RuntimeException;

/**
 * An inbox refused a change, with the refusal code a caller answers by.
 */
final class InboxRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    public static function alreadyMember(string $inboxId, string $actorId): self
    {
        return new self('inbox.already_member', "Actor {$actorId} is a member of inbox {$inboxId} already.");
    }

    public static function notMember(string $inboxId, string $actorId): self
    {
        return new self('inbox.not_member', "Actor {$actorId} is not a member of inbox {$inboxId}.");
    }
}
