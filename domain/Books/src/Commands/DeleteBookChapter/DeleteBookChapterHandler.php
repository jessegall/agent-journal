<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBookChapter;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\BookChapter;

#[Handles(DeleteBookChapterCommand::class)]
final readonly class DeleteBookChapterHandler extends CommandHandler
{
    /**
     * Takes the chapter out of its book.
     */
    public function handle(Actor $actor, BookChapter $chapter): void
    {
        $chapter->removeBy($actor);
    }
}
