<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ListPagePagerData;
use Domain\Books\Commands\PutBackBookChapter\PutBackBookChapterCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Data\DeletedEntriesData;
use Domain\Books\Data\DeletedEntryData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Reads what was deleted from a book and can be put back.
 */
final readonly class DeletedEntryReader
{
    /**
     * The entries one page of the list holds.
     */
    public const int PAGE_SIZE = 50;

    /**
     * The part of the address that names the page of the list.
     */
    public const string PAGE_NAME = 'deleted';

    private const string CHAPTER = 'chapter';

    private const string PAGE = 'page';

    public function __construct(private ActorNameReader $names) {}

    /**
     * How many deleted chapters and pages of the book can be put back.
     */
    public function countOf(Book $book): int
    {
        $chapterCount = $book->chapters()->onlyDeleted()->reorder()->count();
        $pageCount = $book->pages()->deletedAlone()->reorder()->count();

        return $chapterCount + $pageCount;
    }

    /**
     * One page of the deleted chapters of the book and the deleted pages of the chapters that stand, the last deleted
     * first; a page past the last one gives the last.
     *
     * @param  Book  $book
     * @param  int  $page
     * @param  array<string, mixed>  $query  what the address holds, which the links of the pager keep
     * @return DeletedEntriesData
     */
    public function pageOf(Book $book, int $page, array $query): DeletedEntriesData
    {
        $total = $this->countOf($book);
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $shownPage = min(max(1, $page), $lastPage);
        $entries = $this->entriesOn($book, $shownPage);

        $paginator = new LengthAwarePaginator($entries, $total, self::PAGE_SIZE, $shownPage, [
            'pageName' => self::PAGE_NAME,
            'query' => $query,
        ]);

        return DeletedEntriesData::from([
            'entries' => $entries,
            'pager' => ListPagePagerData::fromPaginator($paginator),
        ]);
    }

    /**
     * The entries that stand on the page, chapters and pages in one order.
     *
     * @param  Book  $book
     * @param  int  $page
     * @return list<DeletedEntryData>
     */
    private function entriesOn(Book $book, int $page): array
    {
        $places = $this->placesOn($book, $page);
        $chapterIds = $places->where('part', self::CHAPTER)->pluck('id')->all();
        $pageIds = $places->where('part', self::PAGE)->pluck('id')->all();
        $chapters = $book->chapters()->onlyDeleted()->whereKey($chapterIds)->get()->toBase();
        $pages = $book->pages()->deletedAlone()->whereKey($pageIds)->get()->toBase();
        $names = $this->namesOfDeleters($chapters->concat($pages));
        $chapterEntries = $chapters->map($this->chapterEntryOf(?, $names));
        $pageEntries = $pages->map($this->pageEntryOf(?, $names));
        $entries = $chapterEntries->concat($pageEntries)->keyBy('id');

        $ordered = $places->map(static fn (stdClass $place): DeletedEntryData => $entries->get($place->id));

        return iterator_to_array($ordered, false);
    }

    /**
     * The id of each entry on the page and whether it is a chapter or a page, read without the records.
     *
     * @param  Book  $book
     * @param  int  $page
     * @return Collection<int, stdClass>
     */
    private function placesOn(Book $book, int $page): Collection
    {
        $chapters = $book->chapters()->onlyDeleted()->reorder()->toBase()
            ->select(['id', 'deleted_at'])
            ->selectRaw('? as part', [self::CHAPTER]);

        $pages = $book->pages()->deletedAlone()->reorder()->toBase()
            ->select(['id', 'deleted_at'])
            ->selectRaw('? as part', [self::PAGE]);

        return $chapters->unionAll($pages)
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->forPage($page, self::PAGE_SIZE)
            ->get();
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
