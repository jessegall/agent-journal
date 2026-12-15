<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes;

/**
 * A shelf that fills in its contract.
 */
final class Shelf implements Contracts\Shelf
{
    public function books(): array
    {
        return [];
    }
}
