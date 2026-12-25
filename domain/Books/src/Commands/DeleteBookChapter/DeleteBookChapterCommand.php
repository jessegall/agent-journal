<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBookChapter;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Books\Commands\BookCommand;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;

/**
 * Deletes a chapter of a book with every page in it.
 *
 * @extends BookCommand<null>
 */
#[PageCommand]
#[Policy(Book::class, Authorize::Update)]
final readonly class DeleteBookChapterCommand extends BookCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Book::class)]
        public string $bookId,
        #[Child(BookChapter::class)]
        public string $chapterId,
    ) {}
}
