<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;

/**
 * A subagent a driver started itself: its own actor, and the inbox it works for.
 */
final class RunParticipant extends JournalDto
{
    public function __construct(
        public readonly string $actorId,
        public readonly string $inboxId,
    ) {}
}
