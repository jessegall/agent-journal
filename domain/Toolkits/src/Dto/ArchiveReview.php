<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;

/**
 * What an archive was checked against: the version it was asked at and how many profiles and kits still use the entry.
 */
final class ArchiveReview extends JournalDto
{
    public function __construct(
        public readonly int $expectedVersion,
        public readonly int $blockerCount,
    ) {}
}
