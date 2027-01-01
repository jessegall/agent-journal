<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;

/**
 * What a new guest link holds.
 */
final class GuestInvitationData extends JournalData
{
    public function __construct(
        public readonly string $inboxId,
        public readonly string $inviterActorId,
        public readonly string $handle,
        public readonly string $inviteDigest,
        public readonly string $operationId,
        public readonly int $minutes,
        public readonly bool $withEarlier,
        public readonly string $host,
        public readonly string $door,
        public readonly int $chatSlot,
        public readonly int $journalSlot,
    ) {}
}
