<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Contracts;

/**
 * Anything that holds books.
 */
interface BookHolder
{
    public function books(): array;
}
