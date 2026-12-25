<?php

declare(strict_types=1);

namespace Domain\Books\Commands\UpdateBookChapter;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Resources\BookChapterResource;

/**
 * Gives a chapter of a book another title.
 *
 * @extends BookCommand<BookChapterResource>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class UpdateBookChapterCommand extends BookCommand
{
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        #[Child(BookChapter::class)]
        public string $chapterId,
        public BookChapterData $data,
    ) {}
}
