<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls\Support;

final class Shelf
{
    public function find(string $id, ShelfFilters $filters): Book
    {
        return new Book();
    }

    public function create(string $title, string|null $room = null): Book
    {
        return new Book();
    }

    public function titleOf(string $id): string
    {
        return $this->find($id, ShelfFilters::all())->title;
    }
}
