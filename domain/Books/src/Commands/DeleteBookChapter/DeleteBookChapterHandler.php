<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBookChapter;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\BookChapter;

#[Handles(DeleteBookChapterCommand::class)]
final readonly class DeleteBookChapterHandler extends CommandHandler
{
    /**
     * Deletes the chapter.
     */
    public function handle(BookChapter $chapter): void
    {
        $chapter->delete();
    }
}
