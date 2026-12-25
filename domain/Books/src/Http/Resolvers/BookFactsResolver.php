<?php

declare(strict_types=1);

namespace Domain\Books\Http\Resolvers;

use Domain\Books\Data\BookFactsData;
use Domain\Books\Http\Support\BookFactsReader;
use Domain\Books\Models\Book;

/**
 * Every book, the last changed first.
 */
final readonly class BookFactsResolver
{
    public function __construct(private BookFactsReader $facts) {}

    /**
     * @return list<BookFactsData>
     */
    public function __invoke(): array
    {
        return $this->facts->factsOf(Book::query()->withPageFacts()->lastChangedFirst()->get()->toBase());
    }
}
