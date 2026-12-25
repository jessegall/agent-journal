<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Http\Actions\ReaderActionAddress;
use Domain\Books\Commands\PutBackBookChapter\PutBackBookChapterCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Data\DeletedEntryData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Illuminate\Support\Carbon;

/**
 * Reads what was deleted from a book and can be put back.
 */
final readonly class DeletedEntryReader
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The deleted chapters of the book, and the deleted pages of the chapters that stand, the last deleted first.
     *
     * @param  Book  $book
     * @return list<DeletedEntryData>
     */
    public function entriesOf(Book $book): array
    {
        $chapters = $book->chapters()->onlyDeleted()->get()->toBase()->map($this->chapterEntryOf(...));
        $pages = $book->pages()->deletedAlone()->get()->toBase()->map($this->pageEntryOf(...));

        return $chapters->concat($pages)->sortByDesc('time')->values()->all();
    }

    /**
     * The name of who deleted the chapter or the page.
     */
    public function deleterOf(BookChapter|BookPage $entry): string
    {
        return $entry->deleter_id->map($this->names->nameOf(...))->getOrElse(__('books.writer.gone'));
    }

    /**
     * When the chapter or the page was deleted.
     */
    public function timeOf(BookChapter|BookPage $entry): string
    {
        return Carbon::parse($entry->deleted_at->get())->toIso8601String();
    }

    /**
     * The chapter, which comes back with the pages that were deleted with it.
     */
    private function chapterEntryOf(BookChapter $chapter): DeletedEntryData
    {
        return DeletedEntryData::from([
            'id' => $chapter->id,
            'title' => $chapter->title,
            'detail' => __('books.deleted.chapter'),
            'name' => $this->deleterOf($chapter),
            'time' => $this->timeOf($chapter),
            'putBackHref' => ReaderActionAddress::of(PutBackBookChapterCommand::class, $chapter->book_id, [
                'chapter' => $chapter->id,
                ...ReaderActionAddress::QUIET,
            ]),
        ]);
    }

    /**
     * The page with the title of its chapter.
     */
    private function pageEntryOf(BookPage $page): DeletedEntryData
    {
        return DeletedEntryData::from([
            'id' => $page->id,
            'title' => $page->title,
            'detail' => $page->chapter->title,
            'name' => $this->deleterOf($page),
            'time' => $this->timeOf($page),
            'putBackHref' => ReaderActionAddress::of(PutBackBookPageCommand::class, $page->book_id, [
                'page' => $page->id,
                ...ReaderActionAddress::QUIET,
            ]),
        ]);
    }
}
