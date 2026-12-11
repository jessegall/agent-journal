<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CollectionValues;

use Illuminate\Support\Collection;

final class Shelf
{
    public function titles(Collection $books): array
    {
        return array_values($books->all());
    }

    public function chained(Collection $books): array
    {
        return $books->values()->all();
    }

    public function plain(array $books): array
    {
        return array_values($books);
    }
}
