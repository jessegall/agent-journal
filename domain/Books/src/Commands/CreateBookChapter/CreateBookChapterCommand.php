<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBookChapter;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Resources\BookChapterResource;

/**
 * Adds a chapter to a book.
 *
 * @extends BookCommand<BookChapterResource>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class CreateBookChapterCommand extends BookCommand
{
    /**
     * @param  string  $bookId
     * @param  BookChapterData  $data
     * @param  Option<string>  $previousId  the chapter it comes after; none for the end of the book
     */
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        public BookChapterData $data,
        #[Child(BookChapter::class)]
        public Option $previousId = new None(),
    ) {}
}
