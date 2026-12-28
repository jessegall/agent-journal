<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * Another journal let this one in, so its chat is here now.
 */
final readonly class JournalJoined implements JournalLinkEvent, LinkReachEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
