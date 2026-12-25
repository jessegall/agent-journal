<?php

declare(strict_types=1);

namespace Domain\Books\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Books\Models\Book;

/**
 * Something happened to a book, or to a chapter or a page of it.
 */
#[PlacedIn(Book::class, 'bookId')]
interface BookEvent extends BusMessage
{
    /**
     * The id of the book the event is about.
     */
    public string $bookId { get; }
}
