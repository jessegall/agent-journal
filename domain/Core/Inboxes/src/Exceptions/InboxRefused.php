<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to an inbox is refused; it has a refusal code.
 */
final class InboxRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for adding an actor who is a member of the inbox already.
     */
    public static function alreadyMember(string $inboxId, string $actorId): self
    {
        return new self('inbox.already_member', "Actor {$actorId} is a member of inbox {$inboxId} already.");
    }

    /**
     * The refusal for an actor who is not a member of the inbox.
     */
    public static function notMember(string $inboxId, string $actorId): self
    {
        return new self('inbox.not_member', "Actor {$actorId} is not a member of inbox {$inboxId}.");
    }

    /**
     * The refusal to share a file that is shared already.
     */
    public static function uploadShared(string $uploadId): self
    {
        return new self('inbox.upload_shared', "Upload {$uploadId} is shared already.");
    }
}
