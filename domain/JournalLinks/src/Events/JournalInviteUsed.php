<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * Another journal joined with an invite.
 */
final readonly class JournalInviteUsed implements JournalInviteEvent
{
    public function __construct(public string $inviteId, public string $actorId) {}
}
