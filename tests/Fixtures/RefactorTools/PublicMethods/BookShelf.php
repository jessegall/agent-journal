<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PublicMethods;

final class BookShelf extends Shelf
{
    /**
     * The shelf's title.
     */
    protected function title(): string
    {
        return 'Books';
    }
}
