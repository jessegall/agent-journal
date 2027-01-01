<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;

/**
 * One start of a command an agent ran.
 */
final class CountedStart extends JournalDto
{
    /**
     * @param  string  $segmentId
     * @param  string  $actorId
     * @param  float  $at  seconds since the epoch
     * @param  string  $execution  what tells this run of the segment from its others, so a repeated report counts once
     */
    public function __construct(
        public readonly string $segmentId,
        public readonly string $actorId,
        public readonly float $at,
        public readonly string $execution,
    ) {}
}
