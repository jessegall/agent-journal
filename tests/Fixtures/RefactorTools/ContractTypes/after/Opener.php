<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Openers;

use Tests\Fixtures\RefactorTools\ContractTypes\Shelf;
use Tests\Fixtures\RefactorTools\ContractTypes\Contracts\BookHolder;

/**
 * Opens a shelf.
 */
final readonly class Opener
{
    public function shelf(): BookHolder
    {
        return new Shelf();
    }
}
