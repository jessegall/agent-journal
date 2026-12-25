<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Domain\Books\Models\BookChapter;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A chapter in the contents of a book an agent reads, with its pages in their order.
 */
final class BookContentsChapterData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  list<BookContentsPageData>  $pages
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        #[DataCollectionOf(BookContentsPageData::class)]
        public readonly array $pages,
    ) {}

    /**
     * The chapter with the pages it was read with.
     */
    public static function fromBookChapter(BookChapter $chapter): self
    {
        $pages = $chapter->pagesInOrder->map(BookContentsPageData::fromBookPage(...))->values()->all();

        return new self($chapter->id, $chapter->title, $pages);
    }
}
