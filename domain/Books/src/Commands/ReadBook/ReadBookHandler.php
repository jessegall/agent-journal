<?php

declare(strict_types=1);

namespace Domain\Books\Commands\ReadBook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Books\Data\BookContentsData;
use Domain\Books\Models\Book;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(ReadBookCommand::class)]
final readonly class ReadBookHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Reads the contents and links the book to the agent.
     */
    public function handle(Book $book, Actor $actor): BookContentsData
    {
        $this->agents->linkRecord(RecordReference::of($book), $actor->actorId());

        return BookContentsData::fromBook($book);
    }
}
