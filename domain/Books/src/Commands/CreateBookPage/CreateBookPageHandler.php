<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBookPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;

#[Handles(CreateBookPageCommand::class)]
final readonly class CreateBookPageHandler extends CommandHandler
{
    /**
     * Adds the page after the other one, or at the end of the chapter.
     *
     * @param  Actor  $actor
     * @param  BookChapter  $chapter
     * @param  CreateBookPageData  $data
     * @param  Option<BookPage>  $previous
     * @return BookPage
     */
    public function handle(
        Actor $actor,
        BookChapter $chapter,
        CreateBookPageData $data,
        Option $previous = new None(),
    ): BookPage {
        return $chapter->addPage($actor, $data, $previous);
    }
}
