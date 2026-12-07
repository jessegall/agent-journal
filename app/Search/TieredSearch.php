<?php

declare(strict_types=1);

namespace App\Search;

use App\Processes\Contracts\StatementDeadlineRunner;
use App\Records\Contracts\ReferenceRecognizer;
use App\Search\Contracts\TieredSearch as TieredSearchContract;
use App\Search\Dtos\BodyMatch;
use App\Search\Dtos\HitIdentity;
use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchableBody;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\SourcePosition;
use App\Search\Dtos\TieredSearchSource;
use App\Search\Enums\ScoreTier;
use App\Search\Exceptions\StatementTimedOut;
use App\Search\Exceptions\WorkBudgetSpent;
use App\Support\TextSearch;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The bounded tiered search every domain's provider shares: a complete reference first at tier 500, then blocks of at
 * most 32 rows tier by tier from exact title down to contains, each hit certified at its highest tier, then long texts
 * read in overlapping segments.
 */
final readonly class TieredSearch implements TieredSearchContract
{
    private const int BYTES_PER_CHARACTER = 4;

    private const string TIER = 'tier';

    private const string AFTER = 'after';

    private const string HIGH_LIMIT = 'high_water';

    private const string REFERENCE = 'reference';

    private const string RECORD = 'record';

    private const string OFFSET = 'offset';

    private const string SEGMENT = 'search_segment';

    private const string LENGTH = 'search_length';

    private const string TEXT = 'search_text';

    private const string LINES_BEFORE = 'search_lines_before';

    public function __construct(private StatementDeadlineRunner $deadline) {}

    /**
     * One call of the search over a source: a refresh, the first call, a title tier or the body tier.
     *
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     *
     * @throws StatementTimedOut
     * @throws WorkBudgetSpent
     */
    public function search(SearchQuery|RefreshCandidateQuery $query, TieredSearchSource $source): SearchBatch
    {
        if ($this->isRefreshCandidateQuery($query)) {
            return $this->refresh($query, $source);
        }

        if ($query->position === null) {
            return $this->start($query, $source);
        }

        if ($this->isBodySearch($query, $source)) {
            return $this->scanBodies($query, $query->position, $source, $source->body);
        }

        return $this->scanTitles($query, $query->position, $source);
    }

    /**
     * The complete-reference hit of a numbered record: the record with the recognized number in the journal's
     * group, inside the rows the reader may search, when the reader may open it.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     */
    public function numberedReference(
        SearchQuery $query,
        ReferenceRecognizer $recognizer,
        TieredSearchSource $source,
    ): SearchResult|null {
        $reference = $recognizer->recognize($query->words->text);

        if ($reference === null) {
            return null;
        }

        $model = $source->records()
            ->scopes(['numberedInJournal' => [$reference->number]])
            ->first($source->columns);

        if ($this->hasNoAdmittedModel($model, $source)) {
            return null;
        }

        return $source->hit($model, ScoreTier::Reference);
    }

    /**
     * Fixes the high water, answers a complete reference first, then scans the first block of the top title tier.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     */
    private function start(SearchQuery $query, TieredSearchSource $source): SearchBatch
    {
        $highLimit = $source->records()->max($source->idColumn);

        if (! $this->isHighLimitText($highLimit)) {
            return SearchBatch::nothing();
        }

        $reference = $source->referenceHit($query);

        if ($reference !== null) {
            $first = self::titlePosition(ScoreTier::ExactTitle, '', $highLimit, $reference->reference->id);

            return SearchBatch::more($highLimit, [$reference], $first);
        }

        return $this->scanTitles($query, self::titlePosition(ScoreTier::ExactTitle, '', $highLimit, ''), $source);
    }

    /**
     * One block of the current title tier: its hits are certified, since every later id of this tier sorts after
     * them and every other unseen hit sits in a lower tier.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     */
    private function scanTitles(SearchQuery $query, SourcePosition $position, TieredSearchSource $source): SearchBatch
    {
        $tier = ScoreTier::from($position->integer(self::TIER));
        $highLimit = $position->text(self::HIGH_LIMIT);
        $referenceId = $position->text(self::REFERENCE);
        $after = $position->text(self::AFTER);
        $blockSize = max(1, min(self::BLOCK_RECORD_LIMIT, $query->budget->remainingCandidates()));
        $query->budget->chargeCandidates($blockSize);
        $pattern = $tier->likePattern(TextSearch::literal($query->words->text));

        $block = $this->read($query, fn () => $source->records()
            ->whereLike($source->titleColumn, $pattern, caseSensitive: false)
            ->where($source->idColumn, '>', $after)
            ->where($source->idColumn, '<=', $highLimit)
            ->orderBy($source->idColumn)
            ->limit($blockSize)
            ->get($source->columns));

        $hits = [];
        $lastExamined = $after;

        foreach ($block as $model) {
            if ($this->fillsPage($hits, $query)) {
                break;
            }

            $lastExamined = (string) $model->getKey();

            $isReferenceHit = $lastExamined === $referenceId;

            if ($isReferenceHit) {
                continue;
            }

            if ($this->matchesTitleTier($query, $source, $model, $tier)) {
                $hits[] = $source->hit($model, $tier);
            }
        }

        $examinedWholeBlock = $block->isEmpty() || $lastExamined === (string) $block->last()->getKey();
        $isFinished = $examinedWholeBlock && $block->count() < $blockSize;

        $next = $this->next($isFinished, $tier, $highLimit, $referenceId, $source, $lastExamined);

        if ($next === null) {
            return SearchBatch::exhausted($highLimit, $hits);
        }

        return self::batch($highLimit, $hits, $next);
    }

    /**
     * One step of the body tier: a block of whole first segments, or the next segment of the one long text the
     * last step stopped inside. A text read only in part never yields a head before its match is seen, and the
     * rows read are bounded by the byte budget.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     * @param  SearchableBody<TModel>  $body
     */
    private function scanBodies(
        SearchQuery $query,
        SourcePosition $position,
        TieredSearchSource $source,
        SearchableBody $body,
    ): SearchBatch {
        $highLimit = $position->text(self::HIGH_LIMIT);
        $referenceId = $position->text(self::REFERENCE);
        $after = $position->text(self::AFTER);
        $record = $position->text(self::RECORD);
        $start = $this->startPosition($record, $position);
        $recordLimit = $this->recordLimit($record, $query);
        $query->budget->chargeCandidates($recordLimit);
        $query->budget->chargeBytes($recordLimit * self::SEGMENT_CHARACTER_LIMIT * self::BYTES_PER_CHARACTER);
        $pattern = ScoreTier::BodyContains->likePattern(TextSearch::literal($query->words->text));

        $models = $this->read(
            $query,
            fn () => $this->bodyMatches($source, $body, $pattern, $highLimit, $record, $after, $recordLimit, $start),
        );

        $hits = [];
        $overlap = max(0, mb_strlen($query->words->text) - 1);

        foreach ($models as $model) {
            if ($this->fillsPage($hits, $query)) {
                return self::batch($highLimit, $hits, self::bodyPosition($after, $highLimit, $referenceId));
            }

            $id = (string) $model->getKey();
            $hit = $this->bodyHit($query, $source, $body, $model, $start, $referenceId);

            if ($hit !== null) {
                $hits[] = $hit;
                $after = $id;

                continue;
            }

            $read = $start - 1 + self::SEGMENT_CHARACTER_LIMIT;

            if ($this->hasUnreadBody($model, $read)) {
                $next = self::bodyPosition($after, $highLimit, $referenceId, $id, $read + 1 - $overlap);

                return self::batch($highLimit, $hits, $next);
            }

            $after = $id;
        }

        if ($this->hasReachedEndOfRecords($record, $models, $recordLimit)) {
            return SearchBatch::exhausted($highLimit, $hits);
        }

        return self::batch($highLimit, $hits, self::bodyPosition($after, $highLimit, $referenceId));
    }

    /**
     * The body hit of one row's segment: only for a record whose title holds no tier, so its highest tier is the
     * body, at the character the match starts at in the whole text.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     * @param  SearchableBody<TModel>  $body
     * @param  TModel  $model
     */
    private function bodyHit(
        SearchQuery $query,
        TieredSearchSource $source,
        SearchableBody $body,
        Model $model,
        int $start,
        string $referenceId,
    ): SearchResult|null {
        if ($this->isReferenceOrTitleMatch($model, $referenceId, $query, $source)) {
            return null;
        }

        $segment = (string) $model->getAttribute(self::SEGMENT);

        if (! $query->words->isFoundIn($segment)) {
            return null;
        }

        $column = $query->words->columnIn($segment);
        $line = (int) $model->getAttribute(self::LINES_BEFORE) + substr_count(mb_substr($segment, 0, $column), "\n") + 1;

        return $body->hit($model, new BodyMatch(
            $segment,
            $column,
            $start - 1 + $column,
            $line,
        ));
    }

    /**
     * Rereads the held records in one query inside the reader's live grant and answers each held identity that
     * still matches: a title hit at its current tier, a passage through the source's own check of its text.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     */
    private function refresh(RefreshCandidateQuery $query, TieredSearchSource $source): SearchBatch
    {
        $ids = $query->recordIds();
        $query->budget()->chargePolicyChecks($ids);
        $reference = $source->referenceHit($query->original);

        $models = $this->read($query->original, fn () => $this->recordsWithText($source, $ids));

        $matches = [];

        foreach ($query->candidates as $candidate) {
            $model = $models->get($candidate->recordId);
            $match = $this->currentMatch($query->original, $source, $candidate, $model, $reference);

            if ($match !== null) {
                $matches[] = $match;
            }
        }

        usort($matches, fn (SearchResult $first, SearchResult $second) => $first->compare($second));

        return SearchBatch::refreshed('', $query, $matches);
    }

    /**
     * @param  list<string>  $ids
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     * @return Collection<string, TModel>
     */
    private function recordsWithText(TieredSearchSource $source, array $ids): Collection
    {
        $models = $source->records()->whereIn($source->idColumn, $ids)->select($source->columns);

        if ($source->body !== null) {
            $models->selectRaw("{$source->body->column} as ".self::TEXT);
        }

        return $models->get()->keyBy(fn (Model $model) => (string) $model->getKey());
    }

    /**
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     * @param  TModel|null  $model
     */
    private function currentMatch(
        SearchQuery $query,
        TieredSearchSource $source,
        HitIdentity $candidate,
        Model|null $model = null,
        SearchResult|null $reference = null,
    ): SearchResult|null {
        if ($this->hasNoAdmittedCandidate($model, $source, $candidate)) {
            return null;
        }

        if ($candidate->locationId !== null) {
            $text = (string) $model->getAttribute(self::TEXT);

            return $source->body?->excerpt($model, $text, $candidate, $query->words);
        }

        if ($this->matchesCandidateReference($reference, $candidate)) {
            return $reference;
        }

        $tier = $query->words->titleTier($source->titleOf($model));

        if ($tier === null) {
            return null;
        }

        return $source->hit($model, $tier);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $statement
     * @return TResult
     */
    private function read(SearchQuery $query, Closure $statement): mixed
    {
        return $this->deadline->within($query->budget->remainingMilliseconds(), $statement);
    }

    /**
     * The SQL counting the line breaks before a segment's start, so a hit knows its line without reading the text
     * before it.
     *
     * @param  literal-string  $column
     * @return literal-string
     */
    private static function linesBefore(string $column): string
    {
        $before = "substr({$column}, 1, ?)";

        return "length({$before}) - length(replace({$before}, chr(10), '')) as ".self::LINES_BEFORE;
    }

    /**
     * As many texts as one step may read whole first segments of within its byte budget, at most one block.
     */
    private static function bodyRecordsFor(SearchQuery $query): int
    {
        $byBytes = intdiv($query->budget->remainingBytes(), self::SEGMENT_CHARACTER_LIMIT * self::BYTES_PER_CHARACTER);

        return max(1, min(self::BLOCK_RECORD_LIMIT, $query->budget->remainingCandidates(), $byBytes));
    }

    /**
     * @param  list<SearchResult>  $hits
     */
    private static function batch(string $highLimit, array $hits, SourcePosition $next): SearchBatch
    {
        if (! self::hasHits($hits)) {
            return SearchBatch::scanning($highLimit, $next);
        }

        return SearchBatch::more($highLimit, $hits, $next);
    }

    /**
     * The start of the tier after this title tier: the next title tier, the body tier of a source with a long
     * text, or null when the range is proven empty.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     */
    private static function afterTier(
        ScoreTier $tier,
        string $highLimit,
        string $referenceId,
        TieredSearchSource $source,
    ): SourcePosition|null {
        $next = $tier->nextTitleTier();

        if ($next !== null) {
            return self::titlePosition($next, '', $highLimit, $referenceId);
        }

        if ($source->body === null) {
            return null;
        }

        return self::bodyPosition('', $highLimit, $referenceId);
    }

    private static function titlePosition(
        ScoreTier $tier,
        string $after,
        string $highLimit,
        string $referenceId,
    ): SourcePosition {
        return SourcePosition::of([
            self::TIER => $tier->value,
            self::AFTER => $after,
            self::HIGH_LIMIT => $highLimit,
            self::REFERENCE => $referenceId,
        ]);
    }

    /**
     * A position in the body tier: the last record read whole, and the long text being read in segments, if any,
     * with the character its next segment starts at.
     */
    private static function bodyPosition(
        string $after,
        string $highLimit,
        string $referenceId,
        string $record = '',
        int $offset = 1,
    ): SourcePosition {
        return SourcePosition::of([
            self::TIER => ScoreTier::BodyContains->value,
            self::AFTER => $after,
            self::HIGH_LIMIT => $highLimit,
            self::REFERENCE => $referenceId,
            self::RECORD => $record,
            self::OFFSET => $offset,
        ]);
    }

    private function recordLimit(string $record, SearchQuery $query): int
    {
        if ($this->hasRecordFilter($record)) {
            return 1;
        }

        return self::bodyRecordsFor($query);
    }

    private function startPosition(string $record, SourcePosition $position): int
    {
        if (! $this->hasRecordFilter($record)) {
            return 1;
        }

        return $position->integer(self::OFFSET);
    }

    /**
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     */
    private function next(
        bool $isFinished,
        ScoreTier $tier,
        string $highLimit,
        string $referenceId,
        TieredSearchSource $source,
        string $lastExamined,
    ): SourcePosition|null {
        if ($isFinished) {
            return self::afterTier($tier, $highLimit, $referenceId, $source);
        }

        return self::titlePosition($tier, $lastExamined, $highLimit, $referenceId);
    }

    /**
     * The source's rows whose body holds the pattern, each with the segment of its body that starts at the offset.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     * @param  SearchableBody<TModel>  $body
     * @return EloquentCollection<int, TModel>
     */
    private function bodyMatches(
        TieredSearchSource $source,
        SearchableBody $body,
        string $pattern,
        string $highLimit,
        string $record,
        string $after,
        int $recordLimit,
        int $start,
    ): EloquentCollection {
        return $source->records()
            ->whereLike($body->column, $pattern, caseSensitive: false)
            ->where($source->idColumn, '<=', $highLimit)
            ->when(
                $record === '',
                fn (Builder $models) => $models->where($source->idColumn, '>', $after),
                fn (Builder $models) => $models->where($source->idColumn, $record),
            )
            ->orderBy($source->idColumn)
            ->limit($recordLimit)
            ->select($source->columns)
            ->selectRaw("substr({$body->column}, ?, ?) as ".self::SEGMENT, [$start, self::SEGMENT_CHARACTER_LIMIT])
            ->selectRaw("length({$body->column}) as ".self::LENGTH)
            ->selectRaw(self::linesBefore($body->column), [$start - 1, $start - 1])
            ->get();
    }

    /** @phpstan-assert-if-true RefreshCandidateQuery $query */
    private function isRefreshCandidateQuery(
        SearchQuery|RefreshCandidateQuery $query,
    ): bool {
        return $query instanceof RefreshCandidateQuery;
    }

    /** @phpstan-assert-if-true string $limit */
    private function isHighLimitText(mixed $limit): bool
    {
        return is_string($limit);
    }

    /**
     * @param  array<array-key, mixed>  $hits
     *
     * @phpstan-assert-if-true !array{} $hits
     */
    private static function hasHits(array $hits): bool
    {
        return ! ($hits === []);
    }

    /** @phpstan-assert-if-true !'' $record */
    private function hasRecordFilter(string $record): bool
    {
        return $record !== '';
    }

    /** @param  array<array-key, mixed>  $hits */
    private function fillsPage(array $hits, \App\Search\Dtos\SearchQuery $query): bool
    {
        return count($hits) === $query->pageAllowance;
    }

    /** @param  \App\Search\Dtos\TieredSearchSource<*>  $source */
    /**
     * @template TModel of Model
     * @param TieredSearchSource<TModel> $source
     * @param TModel $model
     */
    private function matchesTitleTier(SearchQuery $query, TieredSearchSource $source, Model $model, ScoreTier $tier): bool
    {
        return $query->words->titleTier($source->titleOf($model)) === $tier;
    }

    private function hasUnreadBody(Model $model, int $read): bool
    {
        return $read < (int) $model->getAttribute(self::LENGTH);
    }

    private function isBodySearch(
        \App\Search\Dtos\SearchQuery $query,
        \App\Search\Dtos\TieredSearchSource $source,
    ): bool
    {
        return $query->position->integer(self::TIER) === ScoreTier::BodyContains->value && $source->body !== null;
    }

    /**
     * @param  \App\Search\Dtos\TieredSearchSource<*>  $source
     * @phpstan-assert-if-false !=null $model
     */
    private function hasNoAdmittedModel(mixed $model, \App\Search\Dtos\TieredSearchSource $source): bool
    {
        return $model === null || ! $source->admitsOpen((string) $model->getKey());
    }

    /** @phpstan-assert-if-true ='' $record */
    private function hasReachedEndOfRecords(mixed $record, mixed $models, int $recordLimit): bool
    {
        return $record === '' && $models->count() < $recordLimit;
    }

    /** @param  \App\Search\Dtos\TieredSearchSource<*>  $source */
    private function isReferenceOrTitleMatch(
        \Illuminate\Database\Eloquent\Model $model,
        string $referenceId,
        \App\Search\Dtos\SearchQuery $query,
        \App\Search\Dtos\TieredSearchSource $source,
    ): bool
    {
        return (string) $model->getKey() === $referenceId || $query->words->titleTier($source->titleOf($model)) !== null;
    }

    /**
     * @param  \App\Search\Dtos\TieredSearchSource<*>  $source
     * @phpstan-assert-if-false !=null $model
     */
    private function hasNoAdmittedCandidate(
        \Illuminate\Database\Eloquent\Model|null $model,
        \App\Search\Dtos\TieredSearchSource $source,
        \App\Search\Dtos\HitIdentity $candidate,
    ): bool
    {
        return $model === null || ! $source->admitsOpen($candidate->recordId);
    }

    /** @phpstan-assert-if-true !=null $reference */
    private function matchesCandidateReference(
        \App\Search\Dtos\SearchResult|null $reference,
        \App\Search\Dtos\HitIdentity $candidate,
    ): bool
    {
        return $reference !== null && $reference->reference->id === $candidate->recordId;
    }
}
