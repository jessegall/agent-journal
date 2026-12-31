<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\BookPage;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A page of a book as an agent reads it: where it stands, how far it is, and its text or its revisions.
 */
final class BookPageReadingData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $bookId
     * @param  string  $chapter  the title of the chapter it stands in
     * @param  string  $title
     * @param  BookPageStatus  $status
     * @param  int  $revision  the number of the revision that was read; 0 for a page without a text
     * @param  Option<string>  $text  in Markdown
     * @param  list<BookPageRevisionLineData>  $revisions  the newest first, when they were requested
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $bookId,
        public readonly string $chapter,
        public readonly string $title,
        public readonly BookPageStatus $status,
        public readonly int $revision,
        public readonly Option $text,
        #[DataCollectionOf(BookPageRevisionLineData::class)]
        public readonly array $revisions,
    ) {}

    /**
     * The page with its text.
     */
    public static function ofText(BookPage $page, int $revision): self
    {
        return self::reading($page, $revision, $page->body);
    }

    /**
     * The page with its newest revisions, without the text of any.
     */
    public static function ofRevisions(BookPage $page, int $revision): self
    {
        return self::reading($page, $revision, new None(), $page->newestRevisions());
    }

    /**
     * Which page it is, where it stands and how far it is, with what was read of it.
     *
     * @param  BookPage  $page
     * @param  int  $revision
     * @param  Option<string>  $text
     * @param  iterable<mixed>  $revisions
     * @return self
     */
    private static function reading(BookPage $page, int $revision, Option $text, iterable $revisions = []): self
    {
        return self::from([
            'id' => $page->id,
            'bookId' => $page->book_id,
            'chapter' => $page->chapter->title,
            'title' => $page->title,
            'status' => $page->status,
            'revision' => $revision,
            'text' => $text,
            'revisions' => $revisions,
        ]);
    }
}
