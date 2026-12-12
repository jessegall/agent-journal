<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationReads;

use Illuminate\Database\Eloquent\Collection;

final readonly class ShelfReader
{
    /**
     * @param  list<string>  $writers
     */
    public function lentBooksOf(Shelf $shelf, array $writers): Collection
    {
        return $shelf->getBooksLentOfWriters($writers);
    }

    public function hasLabel(Shelf $shelf): bool
    {
        return $shelf->findLabel()->isDefined();
    }
}
