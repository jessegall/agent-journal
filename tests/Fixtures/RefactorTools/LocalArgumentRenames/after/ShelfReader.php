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
        $filters = ShelfFilters::standing()->before('top');

        return [$filters];
    }

    /**
     * @return list<ShelfFilters>
     */
    public function around(string $position): array
    {
        $hereFilters = ShelfFilters::standing();
        $olderFilters = $hereFilters->before($position);

        return [$hereFilters, $olderFilters];
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        $filters = ShelfFilters::standing();
        $names = $filters->names();

        return [...$names, $filters::class];
    }
}
