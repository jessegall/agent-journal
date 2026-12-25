<?php

declare(strict_types=1);

namespace Domain\Books\Commands\UpdateBookChapter;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Models\BookChapter;

#[Handles(UpdateBookChapterCommand::class)]
final readonly class UpdateBookChapterHandler extends CommandHandler
{
    /**
     * Changes the title of the chapter.
     */
    public function handle(BookChapter $chapter, BookChapterData $data): BookChapter
    {
        $chapter->updateWith($data);

        return $chapter;
    }
}
