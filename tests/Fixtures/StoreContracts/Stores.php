<?php

declare(strict_types=1);

namespace Tests\Fixtures\StoreContracts;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResourceStore;
use App\Engine\Domains\ListQuery;

/** A class that answers like a store without its name. */
final readonly class ShelfLookups implements ResourceStore {}
final readonly class BooksStore
{
    public function __construct(private CommandBus $commands) {}

    public function find(string $id): Book
    {
        return Book::query()->findOrFail($id);
    }

    public function listQuery(): ListQuery
    {
        return new ListQuery(Book::query()->newestFirst());
    }

    public function create(string $title): Book
    {
        return $this->commands->dispatch(new CreateBookCommand($title));
    }

    /**
     * A text that touches neither a query nor a command.
     */
    public function titleOf(string $title): string
    {
        return "Book {$title}";
    }

    /**
     * @return list<ActorState>
     */
    public function statesOfReader(Actor $actor): array
    {
        return $this->frames->statesOf($actor);
    }

    /**
     * A copy made by the store's own create.
     */
    public function copyOf(Book $book): Book
    {
        return $this->create($book->title);
    }
}

final readonly class ShelvesStore implements ResourceStore
{
    public function count(): int
    {
        return Shelf::query()->count();
    }
}

final readonly class LampsApi {}

final readonly class ChairsApi implements DomainApi {}
