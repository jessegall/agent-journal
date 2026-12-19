<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerChildren;

use App\Engine\Bus\Attributes\Handles;

/**
 * Lends the book.
 */
#[Handles(LendBookCommand::class)]
final readonly class LendBookHandler
{
    /**
     * The shelf that has the book now.
     */
    public function handle(LendBookCommand $command, Shelf $shelf, Shelf $borrower): Shelf
    {
        return $shelf->lend($shelf->getBook($command->bookId), $borrower);
    }
}
