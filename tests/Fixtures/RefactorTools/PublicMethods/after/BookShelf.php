<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PublicMethods;

final class BookShelf extends Shelf
{
    /**
     * The shelf's title.
     */
    public function title(): string
    {
        return 'Books';
    }
}
