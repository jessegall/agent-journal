<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookType;
use Domain\Books\Models\Book;
use Spatie\LaravelData\Attributes\DataCollectionOf;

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
     * @param  BookType  $type
     * @param  Option<string>  $projectId
     * @param  list<BookContentsChapterData>  $chapters
     */
    public function __construct(
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $summary,
        public readonly BookType $type,
        public readonly Option $projectId,
        #[DataCollectionOf(BookContentsChapterData::class)]
        public readonly array $chapters,
    ) {}

    /**
     * The book with its chapters and pages in their order.
     */
    public static function fromBook(Book $book): self
    {
        $chapters = $book->chaptersInOrder()->with(['pagesInOrder' => static fn ($pages) => $pages->withBodyStart()])->get();

        return new self(
            $book->id,
            $book->number,
            $book->title,
            $book->summary,
            $book->type,
            $book->project_id,
            $chapters->map(BookContentsChapterData::fromBookChapter(...))->values()->all(),
        );
    }
}
