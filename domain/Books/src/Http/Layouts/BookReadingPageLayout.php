<?php

declare(strict_types=1);

namespace Domain\Books\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Layouts\ReadingPageLayout;
use Domain\Books\Events\BookEvent;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Events\BookPagesEvent;
use Domain\Books\Http\Support\BookReader;
use Domain\Books\Models\Book;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A book on the reading screen: what every page of it shares is its name and its contents.
 */
abstract class BookReadingPageLayout extends ReadingPageLayout
{
    #[Hidden, FromContainer(BookReader::class)]
    public BookReader $reader;

    /**
     * The book the page belongs to.
     */
    abstract protected function book(): Book;

    /**
     * The id of that book, as the address names it.
     */
    abstract protected function bookId(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function readingSignals(): array
    {
        return [BookEvent::class, BookPageEvent::class, BookPagesEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function readingPlace(): Option
    {
        return new Some(RecordReference::to(Book::class, $this->bookId()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function name(): string
    {
        return $this->book()->title;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function contents(): Option
    {
        return new Some($this->reader->contentsOf($this->book()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function wayBack(): Option
    {
        return new Some(ReadingLinkData::from([
            'label' => __('books.domain.title'),
            'href' => route('books.index'),
        ]));
    }
}
