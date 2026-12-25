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
        $chosen = ShelfFilters::standing()->before('top');

        return [$chosen];
    }

    /**
     * @return list<ShelfFilters>
     */
    public function around(string $position): array
    {
        $here = ShelfFilters::standing();
        $older = $here->before($position);

        return [$here, $older];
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
