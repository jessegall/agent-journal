<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Records\Contracts\RecordRepository;
use App\Records\Pages\Data\RecordCard;
use App\Sharing\Contracts\ShareStatusQuery;
use App\Support\Data\RecordIdentity;
use App\Support\MarkdownText;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Support\RecordPageQuery;
use Spatie\LaravelData\Optional;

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

        $bodyHtml = MarkdownText::body($report->body)->toSafeHtml();
        $isPublic = $this->isPublic($tab, $identity);

        $comments = $this->comments($tab, $identity, $input, $number);

        $links = $this->links($tab, $number);
        $details = $this->details($tab, $number);

        return new ReportRecordView(
            $report,
            $bodyHtml,
            $tab,
            $isPublic,
            $comments,
            $links,
            $details,
        );
    }

    private function isPublic(string $tab, RecordIdentity $identity): bool|null
    {
        if ($tab !== 'text') {
            return null;
        }

        return $this->shares->isPubliclyShared($identity);
    }

    private function comments(
        string $tab,
        RecordIdentity $identity,
        RecordPageRequest $input,
        int $number,
    ): RecordCommentsPartData|Optional {
        if ($tab !== 'text') {
            return Optional::create();
        }

        return RecordCommentsPartData::from([
            'comments' => $this->comments->list($identity, $input->commentsPage()),
            'target' => "report {$number}",
            'reads' => $this->reads->of($identity),
            'version' => '1',
        ]);
    }

    /**
     * @return list<RecordCard>|null
     */
    private function links(string $tab, int $number): array|null
    {
        if ($tab !== 'links') {
            return null;
        }

        return $this->reports->links($number);
    }

    private function details(string $tab, int $number): RecordInspection|Optional
    {
        if ($tab !== 'details') {
            return Optional::create();
        }

        return $this->reports->inspect($number);
    }
}
