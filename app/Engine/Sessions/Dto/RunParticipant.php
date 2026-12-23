<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A subagent a driver started itself: its own actor, and the record it works for.
 */
final class RunParticipant extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $recordId,
    ) {}
}
