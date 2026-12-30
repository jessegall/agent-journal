<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\Option;
use App\Http\Data\Reading\ReadingBlockData;
use App\Http\Support\ReadingText;
use Domain\Books\Data\BookPageNewsData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Domain\Books\Models\BookPageReading;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support;

/**
 * Finds what is new in a book since its viewer read it. To somebody who never opened the book, nothing in it is new.
 */
#[Scoped]
final class BookNewsReader
{
    /**
     * @var array<string, array<string, BookPageNewsData>>
     */
    private array $read = [];

    public function __construct(private readonly CurrentActor $current) {}

    /**
     * What is new on each page of the book, by the id of the page; a page without news is left out.
     *
     * @param  Book  $book
     * @return array<string, BookPageNewsData>
     */
    public function newsIn(Book $book): array
    {
        return $this->read[$book->id] ??= $this->readNewsIn($book);
    }

    /**
     * The page of the book its viewer read last; none for a book they never opened.
     *
     * @param  Book  $book
     * @return Option<BookPage>
     */
    public function lastReadIn(Book $book): Option
    {
        return Option::fromValue($book->pages()->lastReadFirst($this->current->actor())->first());
    }

    /**
     * The pages of the book that are being written, then those that are new to its viewer, each the last changed first.
     * To somebody who never opened the book, the pages written last are new.
     *
     * @param  Book  $book
     * @param  int  $limit  the most pages of each of the two
     * @return list<BookPage>
     */
    public function livePagesOf(Book $book, int $limit): array
    {
        $newest = $book->pages()
            ->withBodyStart()
            ->with('chapter:id,position')
            ->latest('updated_at')
            ->latest('id')
            ->limit($limit);

        $written = $newest->clone()->finished();

        if ($this->lastReadIn($book)->isDefined()) {
            $written->whereKey(array_keys($this->newsIn($book)));
        }

        return [...$newest->beingWritten()->get(), ...$written->get()];
    }

    /**
     * Compares each page with what its viewer saw of it.
     *
     * @param  Book  $book
     * @return array<string, BookPageNewsData>
     */
    private function readNewsIn(Book $book): array
    {
        $pages = BookPage::query()->forBook($book)
            ->started()
            ->withBodyStart()
            ->withReadingsOf($this->current->actor())
            ->lazyById(QueryLimit::RECORD_LIMIT)
            ->collect();

        $readings = $this->readingsOf($pages);
        $openedAt = $readings->min('created_at');
        $changed = [];
        $news = [];

        foreach ($pages as $page) {
            $reading = $readings->get($page->id);

            if ($reading !== null) {
                if ($reading->isBehind($page)) {
                    $changed[] = $page->id;
                }

                continue;
            }

            if ($openedAt !== null && $page->updated_at > $openedAt) {
                $news[$page->id] = BookPageNewsData::ofNewPage();
            }
        }

        foreach (BookPage::query()->findMany($changed) as $page) {
            $news[$page->id] = BookPageNewsData::ofChange(self::newBlocksOf($page, $readings[$page->id]));
        }

        return $news;
    }

    /**
     * What the viewer saw last of the pages, by the id of the page.
     *
     * @param  Support\Collection<int, BookPage>  $pages
     * @return Support\Collection<string, BookPageReading>
     */
    private function readingsOf(Support\Collection $pages): Support\Collection
    {
        return $pages
            ->flatMap(static fn (BookPage $page): Collection => $page->readings)
            ->keyBy('page_id');
    }

    /**
     * The positions of the blocks of the page that were not in the text its viewer saw.
     *
     * @param  BookPage  $page
     * @param  BookPageReading  $reading
     * @return list<int>
     */
    private static function newBlocksOf(BookPage $page, BookPageReading $reading): array
    {
        $seen = $reading->body->map(self::blocksOf(...))->getOrElse([]);
        $blocks = self::blocksOf($page->writtenBody());

        return array_keys(array_diff($blocks, $seen));
    }

    /**
     * The blocks of the text, each as text to compare.
     *
     * @param  string  $body
     * @return list<string>
     */
    private static function blocksOf(string $body): array
    {
        $text = ReadingText::of($body, static fn (string $address): string => $address);

        return array_map(static fn (ReadingBlockData $block): string => $block->toJson(), $text->blocks);
    }
}
