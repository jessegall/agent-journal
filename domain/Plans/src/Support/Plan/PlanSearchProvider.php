<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Plan;

use App\Models\Support\JournalBuilder;
use App\Search\Contracts\SearchProvider;
use App\Search\Contracts\TieredSearch;
use App\Search\Dtos\AdmittedConstraint;
use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\TieredSearchSource;
use App\Search\Enums\ScoreTier;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Models\Plan;

/**
 * Searches plan titles through the shared bounded tiered search, a plan reference such as plan 57 first.
 *
 * @deprecated
 */
final readonly class PlanSearchProvider implements SearchProvider
{
    public function __construct(
        private PlanSearchAccess $access,
        private PlanReferenceRecognizer $recognizer,
        private TieredSearch $titles,
    ) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        $constraints = $this->access->constraints($query->reader);

        if ($constraints->recordIds->hasNoneAllowed()) {
            return SearchBatch::nothing();
        }

        return $this->titles->search($query, new TieredSearchSource(
            admitted: fn () => self::admitted($constraints),
            idColumn: 'id',
            titleColumn: 'title',
            columns: ['id', 'number', 'title'],
            titleOf: fn (Plan $plan): string => $plan->title,
            hitOf: self::hitOf(...),
            admitsOpen: fn (string $planId) => $this->access->admitsOpen($query->reader, $planId),
            referenceOf: fn (SearchQuery $requested, TieredSearchSource $plans): SearchResult|null => $this->titles
                ->numberedReference($requested, $this->recognizer, $plans),
        ));
    }

    /**
     * @return JournalBuilder<Plan>
     */
    private static function admitted(AdmittedConstraint $constraints): JournalBuilder
    {
        return $constraints->applyTo(Plan::query());
    }

    private static function hitOf(Plan $plan, ScoreTier $tier): SearchResult
    {
        return SearchResult::shortened(
            $plan->title,
            $tier === ScoreTier::Reference ? "Plan {$plan->number}" : $plan->title,
            new RecordIdentity(Plan::linkType(), $plan->id),
            $tier,
        );
    }
}
