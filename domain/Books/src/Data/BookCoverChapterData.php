<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chapter on the cover of a book, with its pages in their order.
 */
#[TypeScript]
final class BookCoverChapterData extends JournalData
{
    /**
     * @param  string  $id  the place of the chapter on the cover too
     * @param  string  $title
     * @param  list<BookCoverPageData>  $pages
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        #[DataCollectionOf(BookCoverPageData::class)]
        public readonly array $pages,
    ) {}

    /**
     * The chapter with the pages it was read with, each with what is new on it.
     *
     * @param  BookChapter  $chapter
     * @param  array<string, BookPageNewsData>  $news  by the id of the page
     * @return self
     */
    public static function ofChapter(BookChapter $chapter, array $news): self
    {
        $pages = $chapter->pagesInOrder->toBase()->map(static fn (BookPage $page): BookCoverPageData => (
            BookCoverPageData::ofPage($page, Option::fromArraysValue($news, $page->id))
        ));

        return self::from([
            'id' => $chapter->id,
            'title' => $chapter->title,
            'pages' => $pages->all(),
        ]);
    }
}
