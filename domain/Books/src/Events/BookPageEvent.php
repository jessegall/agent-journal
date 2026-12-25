<?php

declare(strict_types=1);

namespace Domain\Books\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;

/**
 * Something happened to a page of a book.
 */
#[PlacedIn(Book::class, 'bookId')]
#[PlacedIn(BookPage::class, 'pageId')]
interface BookPageEvent extends BusMessage
{
    /**
     * The id of the book the page is of.
     */
    public string $bookId { get; }

    /**
     * The id of the page the event is about.
     */
    public string $pageId { get; }
}
