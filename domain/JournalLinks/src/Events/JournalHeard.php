<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * The other journal is back, or goes by another name.
 */
final readonly class JournalHeard implements JournalLinkEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
