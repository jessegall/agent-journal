<?php

declare(strict_types=1);

namespace Domain\Books\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Books\Models\Book;
use Override;

/**
 * A book was deleted, with every page of it.
 */
final readonly class BookDeleted implements BookEvent, RecordDeletedEvent
{
    public function __construct(public string $bookId, public int $number) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Book::class, $this->bookId);
    }
}
