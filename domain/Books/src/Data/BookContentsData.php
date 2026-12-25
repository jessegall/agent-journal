<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Books\Models\Book;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A book as an agent reads it: what it is, and its chapters with their pages, without the text of any.
 */
final class BookContentsData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $summary
     * @param  list<BookContentsChapterData>  $chapters
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $summary,
        #[DataCollectionOf(BookContentsChapterData::class)]
        public readonly array $chapters,
    ) {}

    /**
     * The book with its chapters and pages in their order.
     */
    public static function fromBook(Book $book): self
    {
        return self::from([
            'id' => $book->id,
            'number' => $book->number,
            'title' => $book->title,
            'summary' => $book->summary,
            'chapters' => $book->allChaptersWithPages(),
        ]);
    }
}
