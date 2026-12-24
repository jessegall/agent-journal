<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * Messages written here arrived in the other journal.
 */
final readonly class LinkedMessagesDelivered implements JournalLinkEvent
{
    public function __construct(public string $linkId, public string $actorId) {}
}
