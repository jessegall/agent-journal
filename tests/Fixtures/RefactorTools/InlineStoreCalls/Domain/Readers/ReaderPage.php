<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Readers;

use Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves\ShelvesStore;

/**
 * A page of another domain, which asks the Shelves store and keeps doing so.
 */
final readonly class ReaderPage
{
    public function __construct(private ShelvesStore $shelves) {}

    public function label(string $id): string
    {
        return $this->shelves->findOrFail($id)->label;
    }
}
