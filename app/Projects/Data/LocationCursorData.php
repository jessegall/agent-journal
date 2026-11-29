<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;

/**
 * A page cursor of the start locations as the page carries it: the directory's cursor, bound to the search and the
 * viewer it was made for, under short keys so the address stays short.
 */
final class LocationCursorData extends Data
{
    public function __construct(
        #[MapName('s')]
        public readonly string $search,
        #[MapName('v')]
        public readonly string $viewer,
        #[MapName('c')]
        public readonly string $cursor,
        #[MapName('a')]
        public readonly bool $isAcrossProjects = false,
    ) {}

    /**
     * Whether the cursor was made for this search and viewer.
     */
    public function isBoundTo(string $search, string $viewer, bool $isAcrossProjects): bool
    {
        return $this->search === $search && $this->viewer === $viewer && $this->isAcrossProjects === $isAcrossProjects;
    }
}
