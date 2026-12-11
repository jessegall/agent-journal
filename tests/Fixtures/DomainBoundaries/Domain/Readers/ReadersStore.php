<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainBoundaries\Domain\Readers;

/**
 * A store of the Readers domain that answers only about its own readers.
 */
final readonly class ReadersStore
{
    public function hasReader(string $actorId): bool
    {
        return $actorId !== '';
    }
}
