<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View\Document;

use App\Http\Navigation\Layout\Data\LayoutMenuData;
use App\Records\Pages\Data\RecordCard;
use Domain\Documents\Data\DocumentFeedbackPartData;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\DraftState;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\Models\LibraryEntry;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The document open on its own page: the document, who edits it, its actions, who may be asked for feedback, the tab
 * it was opened at and that tab's content; a tab not open is not read.
 */
#[TypeScript]
final class DocumentRecordView extends Data
{
    /**
     * @param  list<RevisionCard>|null  $history
     * @param  list<RecordCard>|null  $links
     */
    public function __construct(
        public readonly DocumentView $document,
        public readonly DraftState $editing,
        public readonly LayoutMenuData $actions,
        public readonly DocumentFeedbackPartData $feedback,
        public readonly string $tab,
        public readonly DocumentTextView|null $text,
        public readonly array|null $history,
        public readonly array|null $links,
        public readonly RecordInspection|null $details,
    ) {}

    /**
     * The document's key in the library list, which marks its row as the one open.
     */
    public function libraryKey(): string
    {
        return LibraryEntry::DOCUMENT."-{$this->document->number}";
    }
}
