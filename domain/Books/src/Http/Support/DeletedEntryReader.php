<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Books\Commands\PutBackBookChapter\PutBackBookChapterCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Data\DeletedEntryData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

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
        $chapters = $book->chapters()->onlyDeleted()->get()->toBase();
        $pages = $book->pages()->deletedAlone()->get()->toBase();
        $names = $this->namesOfDeleters($chapters->concat($pages));

        return $chapters->map($this->chapterEntryOf(?, $names))
            ->concat($pages->map($this->pageEntryOf(?, $names)))
            ->sortByDesc('time')
            ->values()
            ->all();
    }

    /**
     * The names of all who deleted one of the entries, by their id, read at once.
     *
     * @param  Collection<int, BookChapter|BookPage>  $entries
     * @return array<string, string>
     */
    private function namesOfDeleters(Collection $entries): array
    {
        $deleterIds = $entries->flatMap(static fn (BookChapter|BookPage $entry): array => [...$entry->deleter_id]);

        return $this->names->namesOf($deleterIds->unique()->values()->all());
    }

    /**
     * The name among these of who deleted the entry; one that is gone has none.
     *
     * @param  BookChapter|BookPage  $entry
     * @param  array<string, string>  $names
     * @return string
     */
    private static function nameAmong(BookChapter|BookPage $entry, array $names): string
    {
        return $entry->deleter_id
            ->flatMap(Option::fromArraysValue($names, ?))
            ->getOrElse(__('books.writer.gone'));
    }

    /**
     * The name of who deleted the chapter or the page.
     */
    public function deleterOf(BookChapter|BookPage $entry): string
    {
        return $entry->deleter_id->map($this->names->nameOrGone(...))->getOrElse(__('books.writer.gone'));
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
     *
     * @param  BookChapter  $chapter
     * @param  array<string, string>  $names
     * @return DeletedEntryData
     */
    private function chapterEntryOf(BookChapter $chapter, array $names): DeletedEntryData
    {
        return DeletedEntryData::from([
            'id' => $chapter->id,
            'title' => $chapter->title,
            'detail' => __('books.deleted.chapter'),
            'name' => self::nameAmong($chapter, $names),
            'time' => $this->timeOf($chapter),
            'putBackHref' => ReaderActionAddress::of(PutBackBookChapterCommand::class, $chapter->book_id, [
                'chapter' => $chapter->id,
                ...ReaderActionAddress::QUIET,
            ]),
        ]);
    }

    /**
     * The page with the title of its chapter.
     *
     * @param  BookPage  $page
     * @param  array<string, string>  $names
     * @return DeletedEntryData
     */
    private function pageEntryOf(BookPage $page, array $names): DeletedEntryData
    {
        return DeletedEntryData::from([
            'id' => $page->id,
            'title' => $page->title,
            'detail' => $page->chapter->title,
            'name' => self::nameAmong($page, $names),
            'time' => $this->timeOf($page),
            'putBackHref' => ReaderActionAddress::of(PutBackBookPageCommand::class, $page->book_id, [
                'page' => $page->id,
                ...ReaderActionAddress::QUIET,
            ]),
        ]);
    }
}
