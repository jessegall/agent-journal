<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Books\Data\Builders\BookPageStateDataBuilder;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Enums\BookPageStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands around a page of a book: how far it is and who writes it, what is open with it, and where each of those is.
 */
#[Buildable]
#[TypeScript]
final class BookPageStateData extends JournalData
{
    use BookPageStateDataBuilder;

    /**
     * @param  BookPageStatus  $status
     * @param  BookWriterData  $writer
     * @param  MenuReferenceData  $menu  the menu of its book
     * @param  string  $bookTitle
     * @param  string  $bookHref
     * @param  Option<BookPagePanel>  $panel  what is open with it; none for the page alone
     * @param  Option<BookPageDeletionData>  $deletion  none for a page that stands in its book
     * @param  Option<WriterChatData>  $writerChat  none without a chat with its writer
     * @param  Option<BookPageNewsData>  $news  none for a page its viewer saw as it is
     * @param  Option<string>  $nextNewHref
     * @param  string  $readHref  keeps that its viewer read it
     * @param  string  $href
     * @param  Option<string>  $commentsHref  none while the domain Comments is off
     * @param  string  $historyHref
     * @param  string  $editHref
     */
    public function __construct(
        public readonly BookPageStatus $status,
        public readonly BookWriterData $writer,
        public readonly MenuReferenceData $menu,
        public readonly string $bookTitle,
        public readonly string $bookHref,
        public readonly Option $panel,
        public readonly Option $deletion,
        public readonly Option $writerChat,
        public readonly Option $news,
        public readonly Option $nextNewHref,
        public readonly string $readHref,
        public readonly string $href,
        public readonly Option $commentsHref,
        public readonly string $historyHref,
        public readonly string $editHref,
    ) {}
}
