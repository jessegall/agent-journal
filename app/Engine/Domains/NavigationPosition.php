<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\JournalDto;

/**
 * Where a navigation entry stands: its section's order, then its place within the section.
 */
final class NavigationPosition extends JournalDto
{
    public function __construct(
        public readonly int $sectionOrder,
        public readonly int $place,
    ) {}

    /**
     * Below zero when it stands before the other, above zero when it stands after it.
     */
    public function compareTo(self $other): int
    {
        return $this->sectionOrder <=> $other->sectionOrder ?: $this->place <=> $other->place;
    }
}
