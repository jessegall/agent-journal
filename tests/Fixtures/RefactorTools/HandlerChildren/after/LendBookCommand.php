<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerChildren;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Some;
use App\Engine\Bus\Attributes\Child;

/**
 * Lends a book of one shelf to another.
 */
final readonly class LendBookCommand
{
    public function __construct(
        #[Target(Shelf::class)]
        public string $shelfId,
        #[Target(Shelf::class)]
        public string $borrowerId,
        #[Child(Book::class, under: new Some('shelfId'))]
        public string $bookId,
    ) {}
}
