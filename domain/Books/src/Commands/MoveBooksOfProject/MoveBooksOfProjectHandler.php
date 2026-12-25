<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBooksOfProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Books\Models\Book;

#[Handles(MoveBooksOfProjectCommand::class)]
final readonly class MoveBooksOfProjectHandler extends CommandHandler
{
    /**
     * Has each book be about the other project.
     */
    public function handle(MoveBooksOfProjectCommand $command): void
    {
        $books = Book::query()->forProject($command->projectId)->newestNumberFirst()->lockForUpdate()->get();

        foreach ($books as $book) {
            $book->moveTo(new Some($command->destinationId));
        }
    }
}
