<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Domain\Books\Models\BookChapter;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chapter on the cover of a book, with its pages in their order.
 */
#[TypeScript]
final class BookCoverChapterData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<BookCoverPageData>  $pages
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(BookCoverPageData::class)]
        public readonly array $pages,
    ) {}

    /**
     * The chapter with the pages it was read with.
     */
    public static function fromBookChapter(BookChapter $chapter): self
    {
        return self::from([
            'title' => $chapter->title,
            'pages' => $chapter->pagesInOrder,
        ]);
    }
}
