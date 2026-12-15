<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelationIds;

use Illuminate\Support\Collection;

final class ShelfPage
{
    public function lentIds(Shelf $shelf): array
    {
        return $shelf->getLentBooks()->pluck('id')->all();
    }

    public function writtenIds(Shelf $shelf): array
    {
        return self::idsOf($shelf->allBooks());
    }

    public function keys(Shelf $shelf): array
    {
        return $shelf->getLentBooks()->modelKeys();
    }

    public function titles(Shelf $shelf): array
    {
        return $shelf->getLentBooks()->pluck('title')->all();
    }

    public function readIds(Shelf $shelf): array
    {
        return $shelf->lentBookIds();
    }

    private static function idsOf(Collection $books): array
    {
        return $books->map(static fn (object $book): string => $book->id)->all();
    }
}
