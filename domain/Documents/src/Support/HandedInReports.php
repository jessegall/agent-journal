<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Carbon\CarbonImmutable;
use Domain\Core\Agents\Contracts\HandedInReportSource;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Models\Document;
use Override;

/**
 * Finds which agents handed in a report.
 */
final readonly class HandedInReports implements HandedInReportSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsWithReport(array $since): array
    {
        if ($since === []) {
            return [];
        }

        // A record keeps whole seconds, so a report of the second the job started in counts.
        $oldest = array_reduce(
            $since,
            static fn (CarbonImmutable $first, CarbonImmutable $next): CarbonImmutable => $first->min($next),
            array_first($since),
        )->startOfSecond();

        $reports = Document::query()->forType(DocumentType::Report)->whereIn('actor_id', array_keys($since))
            ->where('created_at', '>=', $oldest)
            ->get(['id', 'actor_id', 'created_at']);

        return $reports
            ->filter(static fn (Document $report): bool => isset($since[$report->actor_id])
                && $report->created_at->greaterThanOrEqualTo($since[$report->actor_id]->startOfSecond()))
            ->pluck('actor_id')
            ->unique()
            ->values()
            ->all();
    }
}
