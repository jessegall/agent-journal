<?php

declare(strict_types=1);

// Core test support that arranges the Library domain's shelves, which only the domain's own fixtures may do.
use Domain\Library\Models\Bookcase;

final class BookcaseJournal
{
    public function bookcase(): Bookcase
    {
        return Bookcase::create();
    }
}
