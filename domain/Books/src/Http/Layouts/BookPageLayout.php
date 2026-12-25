<?php

declare(strict_types=1);

namespace Domain\Books\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Attributes\RecordReader;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use Domain\Books\Data\BookPageStateData;
use Domain\Books\Data\EditedContentsData;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Http\Requests\BookPageRequest;
use Domain\Books\Http\Support\BookHitReader;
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
    #[Hidden, FromContainer(BookPageRequest::class)]
    public BookPageRequest $request;

    #[Hidden, FromContainer(BookHitReader::class)]
    public BookHitReader $hits;

    /**
     * How far the page is and what is open with it, read again after each change of it.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|BookPageStateData $pageState {
        get => DataResolver::liveReadAt(
            fn (): BookPageStateData => $this->reader->stateOf($this->request->record(), $this->panel()),
            [BookPageEvent::class],
            $this->shownPage(),
        );
    }

    /**
     * The page as the domains add to it, such as the comments on its words.
     */
    #[RecordReader(BookPageRequest::class)]
    public LiveProp|RecordReaderData $record;

    /**
     * The contents with where each change of them goes, read once somebody changes them.
     */
    #[Computed]
    public OptionalProp|EditedContentsData $editedContents {
        get => new OptionalProp(fn (): EditedContentsData => EditedContentsData::fromBook($this->book()));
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
     * The page the address names, which its events are heard of.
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
