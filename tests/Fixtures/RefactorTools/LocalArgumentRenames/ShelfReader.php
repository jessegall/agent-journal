<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LocalArgumentRenames;

final readonly class ShelfReader
{
    /**
     * @return list<ShelfFilters>
     */
    public function open(): array
    {
        $chosen = ShelfFilters::all()->before('top');

        return [$chosen];
    }

    /**
     * @return list<ShelfFilters>
     */
    public function around(string $position): array
    {
        $here = ShelfFilters::all();
        $older = $here->before($position);

        return [$here, $older];
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        $filters = ShelfFilters::all();
        $names = $filters->names();

        return [...$names, $filters::class];
    }
}
