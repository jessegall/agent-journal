<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBookPage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Domain\Books\Resources\BookPageResource;

/**
 * Puts a page right after another one of its book, or first in a chapter.
 *
 * @extends BookCommand<BookPageResource>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class MoveBookPageCommand extends BookCommand
{
    /**
     * @param  string  $bookId
     * @param  string  $pageId
     * @param  Option<string>  $chapterId  the chapter it goes to; none for that of the other page, or else its own
     * @param  Option<string>  $previousId  the page it comes after; none to stand first in the chapter
     */
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        #[Target(BookPage::class)]
        public string $pageId,
        #[Child(BookChapter::class)]
        public Option $chapterId = new None(),
        #[Target(BookPage::class, mustBeFound: true)]
        public Option $previousId = new None(),
    ) {}
}
