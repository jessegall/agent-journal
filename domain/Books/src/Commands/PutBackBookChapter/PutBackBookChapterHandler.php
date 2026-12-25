<?php

declare(strict_types=1);

namespace Domain\Books\Commands\PutBackBookChapter;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;

#[Handles(PutBackBookChapterCommand::class)]
final readonly class PutBackBookChapterHandler extends CommandHandler
{
    /**
     * Puts the chapter back.
     */
    public function handle(PutBackBookChapterCommand $command, Book $book): BookChapter
    {
        return $book->putBackChapter($command->chapter);
    }
}
