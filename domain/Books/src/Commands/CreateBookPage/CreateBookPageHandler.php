<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBookPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Jobs\DockNewBook;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Generator;

#[Handles(CreateBookPageCommand::class)]
final readonly class CreateBookPageHandler extends CommandHandler
{
    /**
     * Adds the page after the other one, or at the end of the chapter; the first written one docks its book.
     *
     * @param  Actor  $actor
     * @param  BookChapter  $chapter
     * @param  CreateBookPageData  $data
     * @param  Option<BookPage>  $previous
     * @return Generator<int, DockNewBook, mixed, BookPage>
     */
    public function handle(
        Actor $actor,
        BookChapter $chapter,
        CreateBookPageData $data,
        Option $previous = new None(),
    ): Generator {
        $page = $chapter->addPage($actor, $data, $previous);

        if ($page->isFirstWrittenOfBook()) {
            yield new DockNewBook($page->book_id);
        }

        return $page;
    }
}
