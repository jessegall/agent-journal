<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainBoundaries\Domain\Shelves;

use Tests\Fixtures\DomainBoundaries\Domain\Shelves\Contracts\ShelvesApi;

/**
 * A menu of the Shelves domain that asks its own store through its contract.
 */
final readonly class ShelfMenu
{
    public function __construct(private ShelvesApi $shelves) {}

    public function isShown(string $shelfId): bool
    {
        return $this->shelves->hasShelf($shelfId);
    }
}
