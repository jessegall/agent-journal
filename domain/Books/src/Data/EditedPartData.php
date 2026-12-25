<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Domain\Books\Commands\MoveBookPage\MoveBookPageCommand;
use Domain\Books\Commands\PutBackBookChapter\PutBackBookChapterCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Commands\UpdateBookChapter\UpdateBookChapterCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chapter or a page in the contents of a book that somebody changes, with where each change of it goes.
 */
#[TypeScript]
final class EditedPartData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  string  $renameHref
     * @param  string  $moveHref
     * @param  string  $deleteHref
     * @param  string  $putBackHref
     * @param  string  $addPageHref  adds a page after this one, or at the end of this chapter
     * @param  list<EditedPartData>  $pages  none for a page
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $renameHref,
        public readonly string $moveHref,
        public readonly string $deleteHref,
        public readonly string $putBackHref,
        public readonly string $addPageHref,
        #[DataCollectionOf(EditedPartData::class)]
        public readonly array $pages,
    ) {}

    /**
     * The chapter with its pages.
     */
    public static function fromBookChapter(BookChapter $chapter): self
    {
        $book = $chapter->book_id;
        $named = [
            'chapter' => $chapter->id,
            ...ReaderActionAddress::QUIET,
        ];

        return self::from([
            'id' => $chapter->id,
            'title' => $chapter->title,
            'renameHref' => ReaderActionAddress::of(UpdateBookChapterCommand::class, $book, $named),
            'moveHref' => ReaderActionAddress::of(MoveBookChapterCommand::class, $book, $named),
            'deleteHref' => ReaderActionAddress::of(DeleteBookChapterCommand::class, $book, $named),
            'putBackHref' => ReaderActionAddress::of(PutBackBookChapterCommand::class, $book, $named),
            'addPageHref' => ReaderActionAddress::of(CreateBookPageCommand::class, $book, $named),
            'pages' => $chapter->pagesInOrder->map(self::fromBookPage(...))->all(),
        ]);
    }

    /**
     * The page, without its text.
     */
    public static function fromBookPage(BookPage $page): self
    {
        $book = $page->book_id;
        $quiet = ReaderActionAddress::QUIET;
        $named = [
            'page' => $page->id,
            ...$quiet,
        ];

        $after = [
            'chapter' => $page->chapter_id,
            'previous' => $page->id,
            ...$quiet,
        ];

        return self::from([
            'id' => $page->id,
            'title' => $page->title,
            'renameHref' => ReaderActionAddress::of(UpdateBookPageCommand::class, $page->id, $quiet),
            'moveHref' => ReaderActionAddress::of(MoveBookPageCommand::class, $book, $named),
            'deleteHref' => ReaderActionAddress::of(DeleteBookPageCommand::class, $page->id, $quiet),
            'putBackHref' => ReaderActionAddress::of(PutBackBookPageCommand::class, $book, $named),
            'addPageHref' => ReaderActionAddress::of(CreateBookPageCommand::class, $book, $after),
        ]);
    }
}
