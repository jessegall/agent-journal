<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls;

use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Library;
use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Shelf;

final readonly class Reader
{
    public function __construct(private Shelf $shelf, private Library $library) {}

    public function named(string $id): string
    {
        return strtoupper($this->shelf->titleOf($id));
    }

    public function namedByPlace(int $place): string
    {
        return $this->shelf->titleOf(id: "book-{$place}");
    }

    public function library(string $id): string
    {
        return $this->library->titleOf($id);
    }
}
