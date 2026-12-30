<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\OutlineEntryData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Books\Data\BookCoverChapterData;
use Domain\Books\Data\BookFactsData;
use Domain\Books\Data\BookProgressData;
use Domain\Books\Data\WriterChatData;
use Domain\Books\Http\Layouts\BookReadingPageLayout;
use Domain\Books\Http\Requests\BookShowRequest;
use Domain\Books\Http\Support\BookFactsReader;
use Domain\Books\Models\Book;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The cover of a book: what it is about, how far it is, and every page of it with its first sentence.
 */
#[TypeScript]
#[PageRequest(BookShowRequest::class)]
#[Route('/books/{book}', 'books.show', ['auth'])]
final class BookShowPage extends BookReadingPageLayout
{
    #[Hidden, FromContainer(BookShowRequest::class)]
    public BookShowRequest $request;

    #[Hidden, FromContainer(BookFactsReader::class)]
    public BookFactsReader $factsReader;

    #[Computed]
    public ClosureLazy|BookFactsData $facts {
        get => Lazy::closure(fn (): BookFactsData => $this->factsReader->factsOfOne($this->request->book()));
    }

    /**
     * What the book is made for, above its title; none for one that started empty.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $typeLabel {
        get => Lazy::closure(fn (): Option => $this->request->book()->typeLabel());
    }

    /**
     * @var ClosureLazy|list<BookCoverChapterData>
     */
    #[Computed]
    #[DataCollectionOf(BookCoverChapterData::class)]
    public ClosureLazy|array $chapters {
        get => Lazy::closure(fn (): array => $this->reader->coverOf($this->book()));
    }

    /**
     * The chapters beside the cover of a long book; none for a short one.
     *
     * @var ClosureLazy|list<OutlineEntryData>
     */
    #[Computed]
    #[DataCollectionOf(OutlineEntryData::class)]
    public ClosureLazy|array $outline {
        get => Lazy::closure(fn (): array => $this->reader->outlineOf($this->book()));
    }

    /**
     * Where the viewer was in the book, and how much of it is new to them.
     */
    #[Computed]
    public ClosureLazy|BookProgressData $progress {
        get => Lazy::closure(fn (): BookProgressData => $this->reader->progressIn($this->book()));
    }

    /**
     * The chat with the writer of the book; none without one.
     *
     * @var ClosureLazy|Option<WriterChatData>
     */
    #[Computed]
    public ClosureLazy|Option $writerChat {
        get => DataResolver::lazyReadOf(fn (): Option => $this->reader->writerChatOf($this->book()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->book()->title;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function book(): Book
    {
        return $this->request->book();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bookId(): string
    {
        return $this->request->bookId();
    }

    /**
     * The cover cannot be searched, as its contents stand there whole.
     */
    #[Override]
    protected function hitGroups(): array
    {
        return [];
    }

    /**
     * The cover has no contents beside it, so nothing changes them.
     */
    #[Override]
    protected function contentsSignals(): array
    {
        return [];
    }

    /**
     * The cover has no article, so nothing changes it.
     */
    #[Override]
    protected function articleSignals(): array
    {
        return [];
    }

    /**
     * The cover shows its contents itself.
     */
    #[Override]
    protected function contents(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function mainComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'pages/books/Cover'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bar(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/CoverTools'));
    }
}
