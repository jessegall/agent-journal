<?php

declare(strict_types=1);

namespace Domain\Books\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Books\Models\BookPage;
use Override;

/**
 * A page was deleted.
 */
final readonly class BookPageDeleted implements BookPageEvent, RecordDeletedEvent
{
    public function __construct(public string $bookId, public string $pageId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(BookPage::class, $this->pageId);
    }
}
