<?php

declare(strict_types=1);

namespace Domain\Books\Commands\PutBackBookPage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;

#[Handles(PutBackBookPageCommand::class)]
final readonly class PutBackBookPageHandler extends CommandHandler
{
    /**
     * Puts the page back.
     */
    public function handle(PutBackBookPageCommand $command, Book $book): BookPage
    {
        return $book->putBackPage($command->page);
    }
}
