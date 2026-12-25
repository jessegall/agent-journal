<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBooksOfProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\Book;
use Domain\Projects\Contracts\ProjectContract;

#[Handles(MoveBooksOfProjectCommand::class)]
final readonly class MoveBooksOfProjectHandler extends CommandHandler
{
    /**
     * Has each book be about the other project.
     */
    public function handle(MoveBooksOfProjectCommand $command, ProjectContract $destination): void
    {
        $books = Book::query()->forProject($command->projectId)->newestNumberFirst()->lockForUpdate()->get();

        foreach ($books as $book) {
            $book->assignProject($destination);
        }
    }
}
