<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BuildableSetters;

use App\Engine\Data\JournalData;
use App\Engine\Data\Attributes\Buildable;

/**
 * A plan's values for a test of builders.
 */
#[Buildable]
final class PlanData extends JournalData
{
    /**
     * @param  list<string>  $steps
     * @param  list<string>  $tags
     */
    public function __construct(
        public readonly string $title,
        public readonly string $goal,
        public readonly array $steps,
        public readonly array $tags,
        public readonly string $room,
        public readonly string $floor,
        public readonly string $colour,
        public readonly string $pages,
        public readonly string $year,
        public readonly string $language,
    ) {}
}
