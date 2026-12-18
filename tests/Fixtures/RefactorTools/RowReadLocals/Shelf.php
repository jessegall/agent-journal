<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RowReadLocals;

/**
 * A shelf of books, read through its query.
 */
final class Shelf
{
    /**
     * The query of shelves.
     */
    public static function query(): object
    {
        return new self();
    }
}
