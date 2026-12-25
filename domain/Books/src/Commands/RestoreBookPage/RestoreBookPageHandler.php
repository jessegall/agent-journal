<?php

declare(strict_types=1);

namespace Domain\Books\Commands\RestoreBookPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\BookPage;
use Domain\Books\Models\BookPageRevision;

#[Handles(RestoreBookPageCommand::class)]
final readonly class RestoreBookPageHandler extends CommandHandler
{
    /**
     * Restores the text of the revision.
     */
    public function handle(BookPage $page, BookPageRevision $revision, Actor $actor): BookPage
    {
        $page->restore($actor, $revision);

        return $page;
    }
}
