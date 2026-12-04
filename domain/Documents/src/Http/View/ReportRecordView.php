<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Http\Pages\ReaderPage\ReaderPage;
use App\Records\Pages\Data\RecordCard;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Models\LibraryEntry;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The report open on its own page: the report, its text as safe HTML, the tab it was opened at and that tab's content,
 * its comments and whether it is shared publicly, its links or its details; a tab not open is not read.
 */
#[TypeScript]
final class ReportRecordView extends Data
{
    public ReaderPage $reader;

    /**
     * @param  list<RecordCard>|null  $links
     */
    public function __construct(
        public readonly ReportView $report,
        public readonly string $bodyHtml,
        public readonly string $tab,
        public readonly bool|null $isPublic,
        public readonly RecordCommentsPartData|Optional $comments,
        public readonly array|null $links,
        public readonly RecordInspection|Optional $details,
    ) {
        $this->reader = ReaderPage::forRecord($this->report->title, $this->report->abstract);
    }

    /**
     * The report's key in the library list, which marks its row as the one open.
     */
    public function libraryKey(): string
    {
        return LibraryEntry::REPORT."-{$this->report->number}";
    }
}
