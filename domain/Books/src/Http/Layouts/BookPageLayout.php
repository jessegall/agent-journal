<?php

declare(strict_types=1);

namespace Domain\Books\Http\Layouts;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Data\ReaderAdditionData;
use App\Http\Enums\ReaderPart;
use App\Http\Support\RecordPartReader;
use Domain\Books\Data\BookPageStateData;
use Domain\Books\Data\DeletedEntriesData;
use Domain\Books\Data\EditedContentsData;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Events\BookPagesEvent;
use Domain\Books\Http\Requests\BookRequest;
use Domain\Books\Http\Support\BookHitReader;
use Domain\Books\Http\Support\DeletedEntryReader;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * One page of a book, with the pages before and after it and what is open with it.
 */
abstract class BookPageLayout extends BookReadingPageLayout
{
    #[Hidden, FromContainer(BookRequest::class)]
    public BookRequest $request;

    #[Hidden, FromContainer(BookHitReader::class)]
    public BookHitReader $hits;

    #[Hidden, FromContainer(DeletedEntryReader::class)]
    public DeletedEntryReader $deletedReader;

    #[Hidden, FromContainer(RecordPartReader::class)]
    public RecordPartReader $recordParts;

    /**
     * How far the page is and what is open with it, read again after each change of it.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|BookPageStateData $pageState {
        get => DataResolver::liveReadInRecord(
            fn (): BookPageStateData => $this->reader->stateOf($this->request->record(), $this->panel()),
            [BookPageEvent::class, BookPagesEvent::class],
            $this->shownPage(),
        );
    }

    /**
     * The comments on the words of the page.
     */
    #[Computed]
    public LiveProp|ReaderAdditionData $recordComments {
        get => $this->recordParts->additionOf(ReaderPart::Comments, $this->request->record(...));
    }

    /**
     * The contents with where each change of them goes, read once somebody changes them.
     */
    #[Computed]
    public OptionalProp|EditedContentsData $editedContents {
        get => new OptionalProp(fn (): EditedContentsData => $this->readEditedContents());
    }

    /**
     * The page of what was deleted from the book that the address names, read once somebody unfolds it.
     */
    #[Computed]
    public OptionalProp|DeletedEntriesData $deletedEntries {
        get => new OptionalProp(fn (): DeletedEntriesData => $this->readDeletedEntries());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return $this->request->record()->title;
    }

    /**
     * The contents of the book with how much was deleted from it.
     */
    private function readEditedContents(): EditedContentsData
    {
        $book = $this->book();

        return EditedContentsData::ofBook($book, $this->deletedReader->countOf($book));
    }

    /**
     * The page of deleted entries the address names.
     */
    private function readDeletedEntries(): DeletedEntriesData
    {
        $page = $this->request->deletedPage();

        return $this->deletedReader->pageOf($this->book(), $page, $this->request->query());
    }

    /**
     * The page the address names, whose changes are shown at once.
     */
    final protected function shownPage(): RecordReference
    {
        return RecordReference::to(BookPage::class, $this->request->recordId());
    }

    /**
     * What is open with the page; none for the page alone.
     *
     * @return Option<BookPagePanel>
     */
    protected function panel(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function book(): Book
    {
        return $this->request->book();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function bookId(): string
    {
        return $this->request->bookId();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function searchLabel(): Option
    {
        return new Some(__('books.page.search'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function hitGroups(): array
    {
        return [$this->hits->groupWith($this->book(), $this->request->words())];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function article(): Option
    {
        return new Some($this->reader->articleOf($this->book(), $this->request->record()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function mainComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'pages/books/Page'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function contentsEditor(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/contents/ContentsEditor'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function bar(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/page/PageTools'));
    }
}
