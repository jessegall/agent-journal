<?php

declare(strict_types=1);

namespace Domain\Books\Commands\UpdateBook;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\UpdateBookData;
use Domain\Books\Models\Book;
use Domain\Books\Resources\BookResource;

/**
 * Changes the title, the line or the type of a book.
 *
 * @extends BookCommand<BookResource>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class UpdateBookCommand extends BookCommand
{
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        public UpdateBookData $data,
    ) {}
}
