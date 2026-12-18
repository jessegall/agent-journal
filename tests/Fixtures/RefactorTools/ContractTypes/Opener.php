<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ContractTypes\Openers;

use Tests\Fixtures\RefactorTools\ContractTypes\Shelf;

/**
 * Opens a shelf.
 */
final readonly class Opener
{
    public function shelf(): Shelf
    {
        return new Shelf();
    }
}
