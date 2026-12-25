<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Enums\BookPageStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands around a page of a book: how far it is and who writes it, what is open with it, and where each of those is.
 */
#[TypeScript]
final class BookPageStateData extends JournalData
{
    /**
     * @param  BookPageStatus  $status
     * @param  BookWriterData  $writer
     * @param  Option<BookPagePanel>  $panel  what is open with it; none for the page alone
     * @param  string  $href
     * @param  string  $commentsHref
     * @param  string  $historyHref
     * @param  string  $editHref
     */
    public function __construct(
        public readonly BookPageStatus $status,
        public readonly BookWriterData $writer,
        public readonly Option $panel,
        public readonly string $href,
        public readonly string $commentsHref,
        public readonly string $historyHref,
        public readonly string $editHref,
    ) {}
}
