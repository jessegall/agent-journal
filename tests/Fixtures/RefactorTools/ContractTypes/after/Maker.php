<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Makers;

use Tests\Fixtures\RefactorTools\ContractTypes\Shelf;

/**
 * Makes a shelf, so it keeps the class.
 */
final readonly class Maker
{
    public function shelf(): Shelf
    {
        return new Shelf();
    }
}
