<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls;

use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Library;
use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Shelf;
use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\ShelfFilters;

final readonly class Reader
{
    public function __construct(private Shelf $shelf, private Library $library) {}

    public function named(string $id): string
    {
        return strtoupper($this->shelf->find($id, ShelfFilters::all())->title);
    }

    public function namedByPlace(int $place): string
    {
        return $this->shelf->find("book-{$place}", ShelfFilters::all())->title;
    }

    public function library(string $id): string
    {
        return $this->library->titleOf($id);
    }
}
