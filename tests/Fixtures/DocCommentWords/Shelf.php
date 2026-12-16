<?php

declare(strict_types=1);

namespace Tests\Fixtures\DocCommentWords;

/**
 * A shelf of books.
 */
final class Shelf
{
    /**
     * Hears every new book and tells the shelf about it.
     */
    public function stock(): void {}

    /**
     * Gives the shelf's label. The label is its name. It never changes. It shows on the page.
     */
    public function label(): string
    {
        return 'Shelf';
    }

    /**
     * Gives the number of books on the shelf.
     *
     * @return int<0, max>
     */
    public function count(): int
    {
        return 0;
    }

    /**
     * The book the reader asks for.
     */
    public function book(): void {}

    /**
     * Keeps watch over the shelf's own books.
     */
    public function guard(): void {}
}
