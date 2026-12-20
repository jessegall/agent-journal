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
        $filters = ShelfFilters::all()->before('top');

        return [$filters];
    }

    /**
     * @return list<ShelfFilters>
     */
    public function around(string $position): array
    {
        $hereFilters = ShelfFilters::all();
        $olderFilters = $hereFilters->before($position);

        return [$hereFilters, $olderFilters];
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
