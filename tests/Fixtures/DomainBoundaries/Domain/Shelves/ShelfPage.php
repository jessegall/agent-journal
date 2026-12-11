<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainBoundaries\Domain\Shelves;

use Tests\Fixtures\DomainBoundaries\Domain\Shelves\Models\Shelf;

/**
 * A page of the Shelves domain that reads its shelves both ways.
 */
final readonly class ShelfPage
{
    public function __construct(
        private string $shelfId,
    ) {}

    public function throughStore(ShelvesStore $shelves): Shelf
    {
        return $shelves->shelf($this->shelfId);
    }

    public function throughModel(): Shelf
    {
        return Shelf::query()->findOrFail($this->shelfId);
    }
}
