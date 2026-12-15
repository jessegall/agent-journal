<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Readers;

use Tests\Fixtures\RefactorTools\ContractTypes\Contracts\Shelf;

/**
 * Reads the books of a shelf it is given.
 */
final readonly class Reader
{
    public function __construct(private Shelf $shelf) {}

    public function books(): array
    {
        return $this->shelf->books();
    }
}
