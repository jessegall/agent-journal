<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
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
     */
    public function __construct(
        public readonly string $title,
        public readonly string $href,
        public readonly BookPageStatus $status,
        public readonly Option $line,
    ) {}

    /**
     * The page without its text.
     */
    public static function fromBookPage(BookPage $page): self
    {
        return self::from([
            'title' => $page->title,
            'href' => $page->address(),
            'status' => $page->status,
            'line' => $page->firstSentence(),
        ]);
    }
}
