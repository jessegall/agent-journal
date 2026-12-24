<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * A chat is shared with the other journal no longer.
 */
final readonly class JournalLinkEnded implements JournalLinkEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
