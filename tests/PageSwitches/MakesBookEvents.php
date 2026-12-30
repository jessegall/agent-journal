<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Options\Some;
use Domain\Books\Commands\CreateBookChapter\CreateBookChapterCommand;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Commands\DeleteBook\DeleteBookCommand;
use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Domain\Books\Commands\MoveBookPage\MoveBookPageCommand;
use Domain\Books\Commands\PutBackBookChapter\PutBackBookChapterCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Commands\RestoreBookPage\RestoreBookPageCommand;
use Domain\Books\Commands\UpdateBook\UpdateBookCommand;
use Domain\Books\Commands\UpdateBookChapter\UpdateBookChapterCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Data\UpdateBookData;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Enums\BookType;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Generator;

/**
 * Makes what happens to a book, its chapters and its pages happen.
 */
trait MakesBookEvents
{
    /**
     * A book that gets another title, summary and type, and whose chapters are added, renamed, moved and deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function bookEvents(PageEvent $event): Generator
    {
        $bookId = $event->idOf('book')->getOrCall($this->book(...));

        yield 'a book is made';

        $this->dispatch(new UpdateBookCommand($bookId, UpdateBookData::new(title: 'Another planner')));

        yield 'a book gets another title';

        $this->dispatch(new UpdateBookCommand($bookId, UpdateBookData::new(summary: 'Who it is for.')));

        yield 'a book gets another summary';

        $this->dispatch(new UpdateBookCommand($bookId, UpdateBookData::new(type: BookType::Manual)));

        yield 'a book gets another type';

        $this->dispatch(new CreateBookChapterCommand($bookId, BookChapterData::new('Repairs')));

        yield 'a book gets a chapter';

        $chapterId = Book::query()->findOrFail($bookId)->chapters()->get()->sortBy('id')->last()->id;

        $this->dispatch(new UpdateBookChapterCommand($bookId, $chapterId, BookChapterData::new('Mending')));

        yield 'a chapter gets another title';

        $this->dispatch(new MoveBookChapterCommand($bookId, $chapterId));

        yield 'a chapter is moved';

        $this->dispatch(new DeleteBookChapterCommand($bookId, $chapterId));

        yield 'a chapter is deleted';

        $this->dispatch(new PutBackBookChapterCommand($bookId, $chapterId));

        yield 'a chapter is put back';

        $this->dispatch(new DeleteBookCommand($this->book()));

        yield 'another book is deleted';
    }

    /**
     * A chapter with a page is made and deleted, which deletes its pages with it.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function bookPagesEvents(PageEvent $event): Generator
    {
        $pageId = $event->idOf('book_page');

        // The pages of a book that is opened on one of them are deleted with its chapter.
        if ($pageId->isDefined()) {
            yield from $this->chapterOfPageEvents($pageId->get());

            return;
        }

        $bookId = $event->idOf('book')->getOrCall($this->book(...));

        $this->dispatch(new CreateBookChapterCommand($bookId, BookChapterData::new('Spares')));

        $chapterId = Book::query()->findOrFail($bookId)->chapters()->get()->sortBy('id')->last()->id;
        $data = CreateBookPageData::new('A spare', 'More.');

        $this->dispatch(new CreateBookPageCommand($bookId, $chapterId, $data));

        yield 'a chapter with a page is made';

        $this->dispatch(new DeleteBookChapterCommand($bookId, $chapterId));

        yield 'a chapter with a page is deleted';
    }

    /**
     * The chapter of the page is deleted, and the page with it.
     *
     * @param  string  $pageId
     * @return Generator<int, string>
     */
    private function chapterOfPageEvents(string $pageId): Generator
    {
        $page = BookPage::query()->findOrFail($pageId);

        $this->dispatch(new DeleteBookChapterCommand($page->book_id, $page->chapter_id));

        yield 'the chapter of the page is deleted';
    }

    /**
     * A page of a book that is written, moved, read, restored and deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function bookPageEvents(PageEvent $event): Generator
    {
        $bookId = $event->idOf('book')->getOrCall($this->book(...));
        $pageId = $event->idOf('book_page')->getOrCall(fn (): string => $this->bookPageIn($bookId));

        yield 'a page is made';

        $this->dispatch(new UpdateBookPageCommand($pageId, UpdateBookPageData::new(title: 'Another page')));

        yield 'a page gets another title';

        $bodyData = UpdateBookPageData::new(body: 'It fits after all.');

        $this->dispatch(new UpdateBookPageCommand($pageId, $bodyData, isNewRevision: true));

        yield 'a page gets another text';

        $writtenData = UpdateBookPageData::new(status: BookPageStatus::Written);

        $this->dispatch(new UpdateBookPageCommand($pageId, $writtenData));

        yield 'a page is written';

        $this->dispatch(new MarkBookPageReadCommand($pageId));

        yield 'a page is read';

        $chapterId = BookPage::query()->findOrFail($pageId)->chapter_id;

        $second = $this->dispatch(new CreateBookPageCommand(
            $bookId,
            $chapterId,
            CreateBookPageData::new('Second page', 'More.'),
        ));

        yield 'another page is made';

        $this->dispatch(new MoveBookPageCommand($bookId, $pageId, previousId: new Some($second->id)));

        yield 'a page is moved';

        $revision = BookPage::query()->findOrFail($pageId)->revisions()->get()->first();

        $this->dispatch(new RestoreBookPageCommand($pageId, $revision->id));

        yield 'an earlier text of a page is restored';

        $this->dispatch(new DeleteBookPageCommand($second->id));

        yield 'a page is deleted';

        $this->dispatch(new PutBackBookPageCommand($bookId, $second->id));

        yield 'a page is put back';
    }
}
