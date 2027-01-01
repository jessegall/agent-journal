<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;

/**
 * The counts that changed since the last time they were collected.
 */
final class CollectedStarts extends JournalDto
{
    /**
     * @param  list<CommandStartCount>  $counts
     * @param  int  $until  the first ten seconds that are not collected yet
     */
    public function __construct(
        public readonly array $counts,
        public readonly int $until,
    ) {}
}
