<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\Books\Commands\CreateBookChapter\CreateBookChapterCommand;
use Domain\Books\Models\Book;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The contents of a book while somebody changes them: its chapters and pages, what was deleted from it, and where a new
 * chapter is added.
 */
#[TypeScript]
final class EditedContentsData extends JournalData
{
    /**
     * @param  list<EditedEntryData>  $chapters
     * @param  list<DeletedEntryData>  $deleted
     * @param  string  $addChapterHref
     */
    public function __construct(
        #[DataCollectionOf(EditedEntryData::class)]
        public readonly array $chapters,
        #[DataCollectionOf(DeletedEntryData::class)]
        public readonly array $deleted,
        public readonly string $addChapterHref,
    ) {}

    /**
     * The contents as they are now, with what can be put back in them.
     *
     * @param  Book  $book
     * @param  list<DeletedEntryData>  $deleted
     * @return self
     */
    public static function ofBook(Book $book, array $deleted): self
    {
        return self::from([
            'chapters' => $book->allChaptersWithPages(),
            'deleted' => $deleted,
            'addChapterHref' => ReaderActionAddress::of(
                CreateBookChapterCommand::class,
                $book->id,
                ReaderActionAddress::QUIET,
            ),
        ]);
    }
}
