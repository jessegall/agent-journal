<?php

declare(strict_types=1);

namespace Domain\Books\Events;

use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Books\Models\BookPage;
use Override;

/**
 * Several pages left a book at once: with their chapter, or with the book itself.
 */
final readonly class BookPagesDeleted implements BookPagesEvent, RecordsDeletedEvent
{
    /**
     * @param  string  $bookId
     * @param  list<string>  $pageIds
     */
    public function __construct(public string $bookId, public array $pageIds) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecords(): array
    {
        return array_map(RecordReference::to(BookPage::class, ?), $this->pageIds);
    }
}
