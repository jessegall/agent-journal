<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a book: how far it is and what it is about, with the pages somebody writes now and those that are new.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class BookCardData extends RecordCardData
{
    /**
     * The component that draws what stands under the title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/BookCardBody';

    /**
     * How many pages the card shows at most.
     */
    private const int SHOWN_PAGES = 3;

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  Option<string>  $summary
     * @param  list<BookCardPageData>  $pages
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly Option $summary,
        #[DataCollectionOf(BookCardPageData::class)]
        public readonly array $pages,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Books, $badge, $status, $href, $body);
    }

    /**
     * The card of the book, read with how many of its pages are written.
     *
     * @param  Book  $book
     * @param  list<BookPage>  $livePages  those that are being written and those that are new
     * @return self
     */
    public static function ofBook(Book $book, array $livePages): self
    {
        $isWriting = $book->pages_in_writing_count > 0;

        $badge = ReaderStateData::from([
            'label' => $isWriting ? __('books.frontend.status.writing') : __('books.card.label'),
            'tone' => $isWriting ? StateTone::Busy : StateTone::Quiet,
        ]);

        $written = trans_choice('books.card.pages', $book->pages_count, ['written' => $book->written_pages_count]);
        $pages = array_map(self::pageOf(...), self::inReadingOrder(array_slice($livePages, 0, self::SHOWN_PAGES)));

        return new self(
            __('books.card.line', ['pages' => $written]),
            $book->title,
            $badge,
            RecordCardStatus::Open,
            $book->address(),
            $book->summary,
            $pages,
        );
    }

    /**
     * The pages in the order the book reads them: by chapter, then by page. The pages must have their chapter loaded.
     *
     * @param  list<BookPage>  $pages
     * @return list<BookPage>
     */
    private static function inReadingOrder(array $pages): array
    {
        usort(
            $pages,
            static fn (BookPage $first, BookPage $second): int => [$first->chapter->position, $first->position]
                <=> [$second->chapter->position, $second->position],
        );

        return $pages;
    }

    /**
     * The page with whether somebody writes it or it is new.
     */
    private static function pageOf(BookPage $page): BookCardPageData
    {
        $isWriting = $page->status->is(BookPageStatus::Writing);

        return BookCardPageData::from([
            'title' => $page->title,
            'href' => $page->address(),
            'label' => $isWriting ? __('books.frontend.status.writing') : __('books.news.new'),
        ]);
    }
}
