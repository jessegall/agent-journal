<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * An invite was cancelled before another journal used it.
 */
final readonly class JournalInviteCancelled implements JournalInviteEvent
{
    public function __construct(public string $inviteId, public string $actorId) {}
}
