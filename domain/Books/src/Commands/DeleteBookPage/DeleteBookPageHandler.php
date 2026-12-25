<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBookPage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\BookPage;

#[Handles(DeleteBookPageCommand::class)]
final readonly class DeleteBookPageHandler extends CommandHandler
{
    /**
     * Deletes the page.
     */
    public function handle(BookPage $page): void
    {
        $page->delete();
    }
}
