<?php

declare(strict_types=1);

namespace Domain\Books\Support;

use Domain\Books\Exceptions\BookRefused;
use Domain\Projects\Contracts\ProjectFinder;

/**
 * Finds the project a book is about.
 */
final readonly class BookProjectFinder
{
    public function __construct(private ProjectFinder $projects) {}

    /**
     * The id of the project that is named; refused when there is none.
     */
    public function named(string $name): string
    {
        return $this->projects->idNamed($name)->getOrThrow(BookRefused::projectGone());
    }
}
