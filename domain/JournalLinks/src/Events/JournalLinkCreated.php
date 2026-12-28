<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * A chat is shared with another journal.
 */
final readonly class JournalLinkCreated implements JournalLinkEvent, LinkReachEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
