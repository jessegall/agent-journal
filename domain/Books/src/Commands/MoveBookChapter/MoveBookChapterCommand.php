<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBookChapter;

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
use Domain\Books\Resources\BookChapterResource;

/**
 * Puts a chapter right after another one of its book, or before all others.
 *
 * @extends BookCommand<BookChapterResource>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class MoveBookChapterCommand extends BookCommand
{
    /**
     * @param  string  $bookId
     * @param  string  $chapterId
     * @param  Option<string>  $previousId  the chapter it comes after; none to stand before all others
     */
    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        #[Child(BookChapter::class)]
        public string $chapterId,
        #[Child(BookChapter::class)]
        public Option $previousId = new None(),
    ) {}
}
