<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * An invite for another journal was made.
 */
final readonly class JournalInviteCreated implements JournalInviteEvent
{
    public function __construct(public string $inviteId, public string $actorId) {}
}
