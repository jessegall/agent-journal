<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBook;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\Book;

/**
 * Deletes a book with every page of it.
 *
 * @extends BookCommand<null>
 */
#[DeletesWork(Book::class)]
#[Policy(Book::class, Authorize::Delete)]
#[PageCommand(outcome: PageOutcome::List)]
final readonly class DeleteBookCommand extends BookCommand
{
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
    ) {}
}
