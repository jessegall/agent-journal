<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * The other journal is not heard any more.
 */
final readonly class JournalWentAway implements JournalLinkEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
