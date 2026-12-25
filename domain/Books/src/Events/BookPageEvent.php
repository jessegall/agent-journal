<?php

declare(strict_types=1);

namespace Domain\Books\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Books\Models\BookPage;

/**
 * Something happened to a page of a book.
 */
#[PlacedIn(BookPage::class, 'pageId')]
interface BookPageEvent extends BookEvent
{
    /**
     * The id of the page the event is about.
     */
    public string $pageId { get; }
}
