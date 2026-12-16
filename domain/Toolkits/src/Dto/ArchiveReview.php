<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;

/**
 * What an archive was checked against: the version it was requested at, how many kits and tools still name the entry, and
 * the keys of the first of them.
 */
final class ArchiveReview extends JournalDto
{
    /**
     * @param  int  $expectedVersion
     * @param  int  $blockerCount
     * @param  list<string>  $firstBlockers
     */
    public function __construct(
        public readonly int $expectedVersion,
        public readonly int $blockerCount,
        public readonly array $firstBlockers,
    ) {}
}
