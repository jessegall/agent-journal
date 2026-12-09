<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Dtos\SummaryPage;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\IdList;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;

/**
 * Filed reports as a short card shows them: the title, where the report stands and the start of its abstract, with its
 * page. One is read by its id, a batch in one query.
 */
final readonly class ReportSummaryProvider implements SummaryProvider
{
    /**
     * The most characters of a report's abstract its short card shows.
     */
    private const int ABSTRACT_CHARACTER_LIMIT = 120;

    public function icon(): Icon
    {
        return Icon::Report;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $summaries = $this->visibleSummaries($id);

        $isUnavailable = $summaries === [];

        if ($isUnavailable) {
            throw RecordUnavailable::forModel(Report::class, $id);
        }

        return $summaries[0];
    }

    public function visibleSummaries(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $reports = ReportResolver::collection($flatIds)->sharedPublished()->ignoringMissing()->resolve();

        return [...$reports->map(self::summary(...))];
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
