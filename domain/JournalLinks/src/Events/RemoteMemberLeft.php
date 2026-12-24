<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * Someone of the other journal no longer takes part.
 */
final readonly class RemoteMemberLeft implements JournalLinkEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
