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
 * The contents of a book while somebody changes them: its chapters and pages, and where a new chapter is added.
 */
#[TypeScript]
final class EditedContentsData extends JournalData
{
    /**
     * @param  list<EditedEntryData>  $chapters
     * @param  string  $addChapterHref
     */
    public function __construct(
        #[DataCollectionOf(EditedEntryData::class)]
        public readonly array $chapters,
        public readonly string $addChapterHref,
    ) {}

    /**
     * The contents as they are now.
     */
    public static function fromBook(Book $book): self
    {
        return self::from([
            'chapters' => $book->allChaptersWithPages(),
            'addChapterHref' => ReaderActionAddress::of(
                CreateBookChapterCommand::class,
                $book->id,
                ReaderActionAddress::QUIET,
            ),
        ]);
    }
}
