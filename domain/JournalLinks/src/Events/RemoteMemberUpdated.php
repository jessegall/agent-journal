<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * Someone of the other journal goes by another name, or is back.
 */
final readonly class RemoteMemberUpdated implements JournalLinkEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
