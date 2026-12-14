<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PageRoutes\src;

/**
 * The books of a shelf beside it.
 */
final class ShelfBooksPage
{
    public const string ROUTE = '/shelves/{shelf}/books';

    public static function route(): string
    {
        return 'shelves.books';
    }
}
