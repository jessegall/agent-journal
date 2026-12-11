<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainBoundaries\Domain\Readers;

use Tests\Fixtures\DomainBoundaries\Domain\Shelves\Models\Shelf;
use Tests\Fixtures\DomainBoundaries\Domain\Shelves\ShelvesStore;

/**
 * A page of the Readers domain that reads a shelf by querying it, and another through the Shelves store.
 */
final readonly class ReaderPage
{
    public function queried(string $shelfId): Shelf
    {
        return Shelf::query()->findOrFail($shelfId);
    }

    public function asked(ShelvesStore $shelves, string $shelfId): Shelf
    {
        return $shelves->shelf($shelfId);
    }
}
