<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Domain\Books\Commands\MoveBookPage\MoveBookPageCommand;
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
final class EditedEntryData extends JournalData
{
    /**
     * The values of the page a change of the contents reads again.
     */
    private const array CHANGED = ['contents', 'editedContents', 'article', 'pageState'];

    /**
     * @param  string  $id
     * @param  string  $title
     * @param  string  $renameHref
     * @param  string  $moveHref
     * @param  PageActionData  $delete
     * @param  string  $addPageHref  adds a page after this one, or at the end of this chapter
     * @param  list<EditedEntryData>  $pages  none for a page
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $renameHref,
        public readonly string $moveHref,
        public readonly PageActionData $delete,
        public readonly string $addPageHref,
        #[DataCollectionOf(EditedEntryData::class)]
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

        $deletion = ReaderActionAddress::of(DeleteBookChapterCommand::class, $book, $named);
        $loss = trans_choice('books.contents.delete_chapter_line', $chapter->pagesInOrder->count());

        return self::from([
            'id' => $chapter->id,
            'title' => $chapter->title,
            'renameHref' => ReaderActionAddress::of(UpdateBookChapterCommand::class, $book, $named),
            'moveHref' => ReaderActionAddress::of(MoveBookChapterCommand::class, $book, $named),
            'delete' => self::deleteOf($deletion, $chapter->title, $loss),
            'addPageHref' => ReaderActionAddress::of(CreateBookPageCommand::class, $book, $named),
            'pages' => $chapter->pagesInOrder,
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

        $deletion = ReaderActionAddress::of(DeleteBookPageCommand::class, $page->id, $quiet);
        $loss = __('books.contents.delete_page_line');

        return self::from([
            'id' => $page->id,
            'title' => $page->title,
            'renameHref' => ReaderActionAddress::of(UpdateBookPageCommand::class, $page->id, $quiet),
            'moveHref' => ReaderActionAddress::of(MoveBookPageCommand::class, $book, $named),
            'delete' => self::deleteOf($deletion, $page->title, $loss),
            'addPageHref' => ReaderActionAddress::of(CreateBookPageCommand::class, $book, $after),
        ]);
    }

    /**
     * The delete of the entry with the title, which asks first, saying what goes with it, and reads the contents again.
     */
    private static function deleteOf(string $address, string $title, string $loss): PageActionData
    {
        return PageActionData::post(__('core.frontend.words.delete'), $address, self::CHANGED)
            ->withConfirm(__('books.contents.delete_question', ['title' => $title]))
            ->withConfirmLine($loss)
            ->asDangerous();
    }
}
