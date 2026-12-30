<?php

declare(strict_types=1);

namespace Domain\Books\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;

/**
 * Something happened to several pages of a book at once.
 */
#[PlacedIn(Book::class, 'bookId')]
#[PlacedIn(BookPage::class, 'pageIds')]
interface BookPagesEvent extends BusMessage
{
    /**
     * The id of the book the pages are of.
     */
    public string $bookId { get; }

    /**
     * The ids of the pages the event is about.
     *
     * @var list<string>
     */
    public array $pageIds { get; }
}
