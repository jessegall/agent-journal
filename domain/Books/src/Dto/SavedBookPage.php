<?php

declare(strict_types=1);

namespace Domain\Books\Dto;

use App\Engine\Data\JournalDto;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\BookPage;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent reads once it saved a page: which page it is, how far it is, and the revision its text now is. The text
 * itself is left out, since the agent just wrote it.
 */
final class SavedBookPage extends JournalDto
{
    /**
     * @param  string  $id
     * @param  BookPageStatus  $status
     * @param  int  $revision  the number of the newest revision; 0 for a page without a text
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly BookPageStatus $status,
        public readonly int $revision,
    ) {}

    /**
     * The page as it was just saved.
     */
    public static function fromBookPage(BookPage $page): self
    {
        return new self($page->id, $page->status, $page->newestRevisionNumber());
    }
}
