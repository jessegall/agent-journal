<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainBoundaries\Domain\Shelves;

use Tests\Fixtures\DomainBoundaries\Domain\Readers\ReadersStore;
use Tests\Fixtures\DomainBoundaries\Domain\Shelves\Models\Shelf;

/**
 * A store that reads its own shelves, and also asks another domain.
 */
final readonly class ShelvesStore
{
    public function __construct(
        private ReadersStore $readers,
    ) {}

    public function shelf(string $id): Shelf
    {
        return Shelf::query()->findOrFail($id);
    }

    public function isReader(string $actorId): bool
    {
        return $this->readers->hasReader($actorId);
    }
}
