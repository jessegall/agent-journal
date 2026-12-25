<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBookPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\BookPage;

#[Handles(DeleteBookPageCommand::class)]
final readonly class DeleteBookPageHandler extends CommandHandler
{
    /**
     * Takes the page out of its book.
     */
    public function handle(Actor $actor, BookPage $page): void
    {
        $page->removeBy($actor);
    }
}
