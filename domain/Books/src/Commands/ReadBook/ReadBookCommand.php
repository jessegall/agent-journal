<?php

declare(strict_types=1);

namespace Domain\Books\Commands\ReadBook;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\BookContentsData;
use Domain\Books\Models\Book;

/**
 * Gives the contents of a book and links the book to its reader.
 *
 * @extends BookCommand<BookContentsData>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReadBookCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
    ) {}
}
