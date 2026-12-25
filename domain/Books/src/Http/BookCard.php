<?php

declare(strict_types=1);

namespace Domain\Books\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Books\Data\BookCardData;
use Domain\Books\Events\BookEvent;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Http\Support\BookNewsReader;
use Domain\Books\Models\Book;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Override;

/**
 * The card of a book, read for all given books at once.
 */
#[ReloadSignal(BookEvent::class, BookPageEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Book::class, BookCardData::class, isOfferedForDock: true)]
final readonly class BookCard extends RecordCard
{
    public function __construct(private BookNewsReader $news) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $books = Book::offeredQuery()->withPageFacts()->findMany($recordIds);
        $cards = [];

        foreach ($books as $book) {
            $cards[$book->id] = BookCardData::ofBook($book, $this->news->livePagesOf($book));
        }

        return $cards;
    }
}
