<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainBoundaries\Domain\Shelves\Contracts;

/**
 * The shelves as other domains look them up.
 */
interface ShelvesApi
{
    public function hasShelf(string $id): bool;
}
