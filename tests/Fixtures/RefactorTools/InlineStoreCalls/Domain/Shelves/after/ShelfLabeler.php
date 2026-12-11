<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves;

use Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves\Models\Shelf;
/**
 * A class whose only dependency is its own domain's store, which it reads.
 */
final readonly class ShelfLabeler
{
    public function labelOf(string $id): string
    {
        return Shelf::query()->findOrFail($id)->label;
    }
}
