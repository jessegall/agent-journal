<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationHasReads;

/**
 * A shelf that asks its relations for a book.
 */
final class Shelf
{
    use ShelfRelationApi;

    /**
     * Whether a book of the shelf is lent.
     */
    public function isOpen(): bool
    {
        $lent = $this->findLentBook();

        if ($lent->isEmpty()) {
            return true;
        }

        return $this->findLentBook()->isDefined();
    }

    /**
     * The title of the lent book.
     */
    public function title(): string
    {
        $lent = $this->findLentBook();

        if ($lent->isDefined()) {
            return $lent->get();
        }

        return 'none';
    }

    /**
     * Whether the shelf stands in a room.
     */
    public function isPlaced(): bool
    {
        return $this->findRoom()->isDefined();
    }

    /**
     * What the shelf says of its lent book, asked twice.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $lent = $this->findLentBook();
        $lines = [];

        if (! $lent->isEmpty()) {
            $lines[] = 'lent';
        }

        if ($lent->isEmpty()) {
            $lines[] = 'complete';
        }

        return $lines;
    }
}
