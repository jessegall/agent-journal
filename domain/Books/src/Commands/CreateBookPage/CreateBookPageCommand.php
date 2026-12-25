<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBookPage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Domain\Books\Resources\BookPageResource;

/**
 * Adds a page to a chapter of a book.
 *
 * @extends BookCommand<BookPageResource>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class CreateBookPageCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $bookId
     * @param  string  $chapterId
     * @param  CreateBookPageData  $data
     * @param  Option<string>  $previousId  the page it comes after; none for the end of the chapter
     */
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        #[Child(BookChapter::class)]
        public string $chapterId,
        public CreateBookPageData $data,
        #[Target(BookPage::class, mustBeFound: true)]
        public Option $previousId = new None(),
    ) {}
}
