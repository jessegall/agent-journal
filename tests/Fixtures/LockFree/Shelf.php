<?php

declare(strict_types=1);

namespace Tests\Fixtures\LockFree;

/**
 * A shelf that locks its books before it writes, and one that asks for a lock by name.
 */
final class Shelf
{
    public function reserve(object $books, object $database): void
    {
        $books->whereKey('dune')->lockForUpdate()->first();
        $books->whereKey('dune')->sharedLock()->first();
        $database->select('select pg_advisory_xact_lock(?)', ['shelf']);
        $database->select('select * from books for update');
    }

    public function find(object $books): object
    {
        return $books->whereKey('a book for updates')->first();
    }
}
