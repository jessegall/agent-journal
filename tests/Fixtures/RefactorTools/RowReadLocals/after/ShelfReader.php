<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RowReadLocals;

/**
 * Reads shelves by their ids.
 */
final readonly class ShelfReader
{
    /**
     * The books on the shelf.
     *
     * @return list<string>
     */
    public function booksOf(string $shelfId): array
    {
        $shelf = Shelf::query()->findOrFail($shelfId);
        return $shelf->bookTitles();
    }

    /**
     * The shelf as it is sent out.
     */
    public function resourceOf(string $shelfId): object
    {
        return Shelf::query()->findOrFail($shelfId)->asResource();
    }

    /**
     * The label of the shelf beside another one.
     */
    public function labelBeside(string $shelfId, object $shelf): string
    {
        return $shelf->label.Shelf::query()->findOrFail($shelfId)->label();
    }
}
