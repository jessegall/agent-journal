<?php

declare(strict_types=1);

namespace Domain\Books\Commands\PutBackBookChapter;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\Book;
use Domain\Books\Resources\BookChapterResource;

/**
 * Puts a deleted chapter back where it stood in its book.
 *
 * @extends BookCommand<BookChapterResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class PutBackBookChapterCommand extends BookCommand
{
    /**
     * @param  string  $bookId
     * @param  string  $chapter  the id of the chapter, which no other command finds while it is deleted
     */
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        public string $chapter,
    ) {}
}
