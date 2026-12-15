<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Contracts;

/**
 * What a shelf offers.
 */
interface Shelf
{
    public function books(): array;
}
