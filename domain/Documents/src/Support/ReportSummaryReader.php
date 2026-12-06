<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Http\Navigation\Enums\Icon;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Dtos\SummaryPage;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;

/**
 * Filed reports as a short card shows them: the title, where the report stands and the start of its abstract, with its
 * page. One is read by its id, a batch in one query.
 */
final readonly class ReportSummaryReader implements SummaryProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ReportResolver $report,

    ) {}

    public function icon(): Icon
    {
        return Icon::Report;
    }

    /**
     * The most characters of a report's abstract its short card shows.
     */
    private const int ABSTRACT_CHARACTER_LIMIT = 120;

    public function requireReadable(string $id): RecordSummary
    {
        $unavailable = RecordUnavailable::forModel(Report::class, $id);
        $report = $this->report->sharedPublishedWithId($id)->refusing($unavailable)->one()->resolve();

        return self::summary($report);
    }

    public function ownerOf(string $id): ProjectOwner
    {
        $report = $this->report->ofId($id)->refusing(RecordUnavailable::forModel(Report::class, $id))->one()->resolve();

        return $report->projectOwner();
    }

    public function visibleSummaries(array $ids): array
    {
        $reports = $this->report->sharedPublishedAmong($ids)->many()->resolve();

        return array_values($reports->map(self::summary(...))->all());
    }

    private static function summary(Report $report): RecordSummary
    {
        $abstract = mb_strimwidth($report->abstract, 0, self::ABSTRACT_CHARACTER_LIMIT, '…');

        return new RecordSummary(
            $report->id,
            $report->title,
            $report->attention->standing(),
            [new SummaryLine('abstract', $abstract)],
            page: new SummaryPage('documents.report', 'report', (string) $report->number),
        );
    }
}
