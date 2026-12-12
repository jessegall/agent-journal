<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StoreInterfaces;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\Contracts\DomainApi;

/** A class that answers like a store without its name. */
final readonly class ShelfLookups implements ResourceStore {}
final readonly class BooksStore implements ResourceStore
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
}

final readonly class ShelvesStore implements ResourceStore
{
    public function count(): int
    {
        return Shelf::query()->count();
    }
}

/** The API of a domain, without its interface. */
final readonly class LampsApi implements DomainApi {}
