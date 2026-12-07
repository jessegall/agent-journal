<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Report;

use App\Search\Contracts\SearchProvider;
use App\Search\Contracts\TieredSearch;
use App\Search\Dtos\AdmittedConstraint;
use App\Search\Dtos\BodyMatch;
use App\Search\Dtos\HitIdentity;
use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchableBody;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\SearchText;
use App\Search\Dtos\TieredSearchSource;
use App\Search\Enums\ScoreTier;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use Domain\Documents\Dtos\PublicationLocation;
use Domain\Documents\Models\Report;

/**
 * Searches reports through the shared bounded tiered search: a reference such as report 351 first, then the title,
 * then the body, whose hits name the line they were found at.
 */
final readonly class ReportSearchProvider implements SearchProvider
{
    private const int EXCERPT_CONTEXT_CHARACTERS = 60;

    public function __construct(
        private ReportSearchAccess $access,
        private ReportReferenceRecognizer $recognizer,
        private TieredSearch $tiers,
    ) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        $constraints = $this->access->constraints($query->reader);

        if ($constraints->recordIds->hasNoneAllowed()) {
            return SearchBatch::nothing();
        }

        return $this->tiers->search($query, new TieredSearchSource(
            admitted: fn () => self::admitted($constraints),
            idColumn: 'id',
            titleColumn: 'title',
            columns: ['id', 'number', 'title'],
            titleOf: fn (Report $report): string => $report->title,
            hitOf: self::hitOf(...),
            admitsOpen: fn (string $reportId) => $this->access->admitsOpen($query->reader, $reportId),
            referenceOf: fn (SearchQuery $requested, TieredSearchSource $reports): SearchResult|null => $this->tiers
                ->numberedReference($requested, $this->recognizer, $reports),
            body: new SearchableBody('body', self::bodyHit(...), self::currentLocation(...)),
        ));
    }

    /**
     * @return JournalBuilder<Report>
     */
    private static function admitted(AdmittedConstraint $constraints): JournalBuilder
    {
        return $constraints->applyTo(Report::query());
    }

    private static function hitOf(Report $report, ScoreTier $tier): SearchResult
    {
        return SearchResult::shortened(
            $report->title,
            $tier === ScoreTier::Reference ? "Report {$report->number}" : $report->title,
            new RecordIdentity(Report::linkType(), $report->id),
            $tier,
        );
    }

    private static function bodyHit(Report $report, BodyMatch $match): SearchResult
    {
        $excerpt = $match->excerpt(self::EXCERPT_CONTEXT_CHARACTERS);

        return SearchResult::shortened(
            $report->title,
            $excerpt,
            new RecordIdentity(Report::linkType(), $report->id),
            ScoreTier::BodyContains,
            new PublicationLocation(null, $match->line)->location(),
        );
    }

    /**
     * A held excerpt as it stands now: the same line that still holds the words, while the title holds no tier.
     */
    private static function currentLocation(
        Report $report,
        string $body,
        HitIdentity $held,
        SearchText $words,
    ): SearchResult|null {
        if (! PublicationLocation::isId($held->locationId)) {
            return null;
        }

        $location = PublicationLocation::fromId($held->locationId);
        $excerpt = $location->excerptOf($body);

        if (self::hasExcludedExcerpt($words, $report, $excerpt)) {
            return null;
        }

        $column = $words->columnIn($excerpt);

        return self::bodyHit($report, new BodyMatch(
            $excerpt,
            $column,
            0,
            $location->line,
        ));
    }

    private static function hasExcludedExcerpt(
        \App\Search\Dtos\SearchText $words,
        \Domain\Documents\Models\Report $report,
        string $excerpt,
    ): bool
    {
        return $words->titleTier($report->title) !== null || ! $words->isFoundIn($excerpt);
    }
}
