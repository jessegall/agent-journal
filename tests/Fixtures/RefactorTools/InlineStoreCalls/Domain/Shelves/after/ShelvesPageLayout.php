<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves;

use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves\Models\Shelf;

/**
 * A page that lists the newest shelves, which the tool cannot inline, and one shelf, which it can.
 */
abstract class ShelvesPageLayout
{
    #[Hidden, FromContainer(ShelvesStore::class)]
    public ShelvesStore $shelves;

    public function newest(): array
    {
        return $this->shelves->newest();
    }

    public function shown(string $id): string
    {
        return Shelf::query()->findOrFail($id)->label;
    }
}
