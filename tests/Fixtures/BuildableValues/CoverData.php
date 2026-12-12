<?php

declare(strict_types=1);

namespace Tests\Fixtures\BuildableValues;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;

/**
 * A book's values for a test of builders.
 */
#[Buildable]
final class CoverData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $author,
        public readonly string $shelf,
        public readonly string $room,
        public readonly string $floor,
        public readonly string $colour,
        public readonly string $pages,
        public readonly string $year,
        public readonly string $language,
        public readonly string $publisher,
    ) {}
}
