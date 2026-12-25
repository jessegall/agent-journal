<?php

declare(strict_types=1);

namespace Domain\Books\Commands\PutBackBookPage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\Book;
use Domain\Books\Resources\BookPageResource;

/**
 * Puts a deleted page back where it stood in its book.
 *
 * @extends BookCommand<BookPageResource>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class PutBackBookPageCommand extends BookCommand
{
    /**
     * @param  string  $bookId
     * @param  string  $page  the id of the page, which no other command finds while it is deleted
     */
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        public string $page,
    ) {}
}
