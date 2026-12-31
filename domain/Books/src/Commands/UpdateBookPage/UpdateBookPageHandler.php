<?php

declare(strict_types=1);

namespace Domain\Books\Commands\UpdateBookPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Jobs\DockNewBook;
use Domain\Books\Models\BookPage;
use Generator;

#[Handles(UpdateBookPageCommand::class)]
final readonly class UpdateBookPageHandler extends CommandHandler
{
    /**
     * Updates the page with the given changes. Who wrote them has read them, and the first written one docks its book.
     *
     * @return Generator<int, DockNewBook, mixed, BookPage>
     */
    public function handle(
        UpdateBookPageCommand $command,
        BookPage $page,
        Actor $actor,
        UpdateBookPageData $data,
    ): Generator {
        $wasWritten = $page->status->is(BookPageStatus::Written);

        $page->updateWith($actor, $data, $command->isNewRevision);

        $page->markReadBy($actor);

        if (! $wasWritten && $page->isFirstWrittenOfBook()) {
            yield new DockNewBook($page->book_id);
        }

        return $page;
    }
}
