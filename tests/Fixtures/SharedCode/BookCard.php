<?php

declare(strict_types=1);

namespace Tests\Fixtures\SharedCode;

/**
 * The card of a book.
 */
final readonly class BookCard
{
    public function __construct(private Books $records) {}

    public function cardsOf(array $ids): array
    {
        $cards = [];

        foreach ($this->records->findMany($ids) as $record) {
            $cards[$record->id] = new Card($record->title, $record->status->label());
        }

        return $cards;
    }

    public function events(): array
    {
        return [BookUpdated::class];
    }
}
