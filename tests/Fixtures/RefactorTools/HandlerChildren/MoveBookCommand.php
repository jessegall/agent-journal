<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerChildren;

use App\Engine\Bus\Attributes\Target;

/**
 * Moves a book to a place on its shelf.
 */
final readonly class MoveBookCommand
{
    public function __construct(
        #[Target(Shelf::class)]
        public string $shelfId,
        public string $bookId,
        public int $place,
    ) {}
}
