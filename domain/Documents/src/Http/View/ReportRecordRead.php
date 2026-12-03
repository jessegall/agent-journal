<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Records\Contracts\RecordRepository;
use App\Sharing\Contracts\ShareStatusQuery;
use App\Support\MarkdownText;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Support\RecordPageQuery;

/**
 * One report read for its own page: the report and its text, and only the tab the page was opened at.
 */
final readonly class ReportRecordRead
{
    public function __construct(
        private ReportRepository $reports,
        private CommentRepository $comments,
        private RecordRepository $records,
        private ShareStatusQuery $shares,
        private RecordPageQuery $reads,
    ) {}

    public function read(RecordPageRequest $input): ReportRecordView
    {
        $number = $input->reportNumber();
        $report = $this->reports->show($number);
        $identity = $this->records->identify(RecordReference::of('report', $number));
        $tab = $input->chosenTab('text');

        return new ReportRecordView(
            $report,
            MarkdownText::body($report->body)->toSafeHtml(),
            $tab,
            $tab === 'text' ? $this->shares->isPubliclyShared($identity) : null,
            $tab === 'text' ? RecordCommentsPartData::from([
                'comments' => $this->comments->list($identity, $input->commentsPage()),
                'target' => "report {$number}",
                'reads' => $this->reads->of($identity),
                'version' => '1',
            ]) : null,
            $tab === 'links' ? $this->reports->links($number) : null,
            $tab === 'details' ? $this->reports->inspect($number) : null,
        );
    }
}
