<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\BookPage;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A page in the contents of a book an agent reads: its title, how far it is and its first sentence.
 */
final class BookContentsPageData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  BookPageStatus  $status
     * @param  Option<string>  $line
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $title,
        public readonly BookPageStatus $status,
        public readonly Option $line,
    ) {}

    /**
     * The page without its text.
     */
    public static function fromBookPage(BookPage $page): self
    {
        return self::from([
            'id' => $page->id,
            'title' => $page->title,
            'status' => $page->status,
            'line' => $page->firstSentence(),
        ]);
    }
}
