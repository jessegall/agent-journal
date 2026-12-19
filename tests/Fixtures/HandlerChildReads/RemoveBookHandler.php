<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerChildReads;

use App\Engine\Bus\Attributes\Handles;

/**
 * Removes the book the bus hands it.
 */
#[Handles(RemoveBookCommand::class)]
final readonly class RemoveBookHandler
{
    /**
     * The shelf without the book.
     */
    public function handle(Shelf $shelf, Book $book): Shelf
    {
        $shelf->remove($book);

        return $shelf;
    }
}
