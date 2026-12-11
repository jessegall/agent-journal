<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves;

/**
 * A class whose only dependency is its own domain's store, which it reads.
 */
final readonly class ShelfLabeler
{
    public function __construct(private ShelvesStore $shelves) {}

    public function labelOf(string $id): string
    {
        return $this->shelves->findOrFail($id)->label;
    }
}
