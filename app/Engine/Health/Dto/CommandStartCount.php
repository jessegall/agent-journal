<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;

/**
 * How many commands an agent started in one place in ten seconds.
 */
final class CommandStartCount extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  CommandPlace  $place
     * @param  int  $interval  the ten seconds, counted from the epoch
     * @param  int  $starts
     */
    public function __construct(
        public readonly string $actorId,
        public readonly CommandPlace $place,
        public readonly int $interval,
        public readonly int $starts,
    ) {}
}
