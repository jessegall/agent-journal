<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Models\Book;
use Domain\Books\Support\BookProjectFinder;

#[Handles(CreateBookCommand::class)]
final readonly class CreateBookHandler extends CommandHandler
{
    public function __construct(private BookProjectFinder $projects) {}

    /**
     * Creates the book about its project, or about the one its writer works in, if any.
     */
    public function handle(Actor $actor, CreateBookData $data): Book
    {
        $project = $data->project->map($this->projects->named(...))->orElse($this->projects->ofWork($actor));

        return Book::create($actor, $project, $data);
    }
}
