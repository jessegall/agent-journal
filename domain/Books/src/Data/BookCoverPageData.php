<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\BookPage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page on the cover of a book: its title, its first sentence and how far it is.
 */
#[TypeScript]
final class BookCoverPageData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $href
     * @param  BookPageStatus  $status
     * @param  Option<string>  $line
     * @param  Option<string>  $news  what is new on it for its viewer, in a few words
     */
    public function __construct(
        public readonly string $title,
        public readonly string $href,
        public readonly BookPageStatus $status,
        public readonly Option $line,
        public readonly Option $news,
    ) {}

    /**
     * The page without its text, with what is new on it.
     *
     * @param  BookPage  $page
     * @param  Option<BookPageNewsData>  $news
     * @return self
     */
    public static function ofPage(BookPage $page, Option $news = new None()): self
    {
        return self::from([
            'title' => $page->title,
            'href' => $page->address(),
            'status' => $page->status,
            'line' => $page->firstSentence(),
            'news' => $news->map(static fn (BookPageNewsData $found): string => $found->label),
        ]);
    }

    /**
     * The page without what is new on it.
     */
    public static function fromBookPage(BookPage $page): self
    {
        return self::ofPage($page);
    }
}
