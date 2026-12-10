<?php

declare(strict_types=1);

namespace Domain\Rules\Support;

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
use Domain\Rules\Models\Rule;

/**
 * Searches rule texts through the shared bounded tiered search, a rule reference such as rule 34 first. A rule has
 * no title, so its text stands in the title tiers and its number titles the hit.
 *
 * @deprecated
 */
final readonly class RuleSearchProvider implements SearchProvider
{
    public function __construct(
        private RuleSearchAccess $access,
        private RuleReferenceRecognizer $recognizer,
        private TieredSearch $texts,
    ) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        $constraints = $this->access->constraints($query->reader);

        if ($constraints->recordIds->hasNoneAllowed()) {
            return SearchBatch::nothing();
        }

        return $this->texts->search($query, new TieredSearchSource(
            admitted: fn () => self::admitted($constraints),
            idColumn: 'id',
            titleColumn: 'text',
            columns: ['id', 'number', 'text'],
            titleOf: fn (Rule $rule): string => $rule->text,
            hitOf: self::hitOf(...),
            admitsOpen: fn (string $ruleId) => $this->access->admitsOpen($query->reader, $ruleId),
            referenceOf: fn (SearchQuery $requested, TieredSearchSource $rules): SearchResult|null => $this->texts
                ->numberedReference($requested, $this->recognizer, $rules),
        ));
    }

    /**
     * @return JournalBuilder<Rule>
     */
    private static function admitted(AdmittedConstraint $constraints): JournalBuilder
    {
        return $constraints->applyTo(Rule::query());
    }

    private static function hitOf(Rule $rule, ScoreTier $tier): SearchResult
    {
        return SearchResult::shortened(
            $rule->text,
            "Rule {$rule->number}",
            new RecordIdentity(Rule::linkType(), $rule->id),
            $tier,
        );
    }
}
