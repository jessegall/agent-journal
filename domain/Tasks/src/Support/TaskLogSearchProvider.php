<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Models\Support\JournalBuilder;
use App\Processes\Contracts\StatementDeadlineRunner;
use App\Search\Contracts\SearchProvider;
use App\Search\Dtos\AdmittedConstraint;
use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\SourcePosition;
use App\Search\Enums\ScoreTier;
use App\Support\Data\RecordIdentity;
use App\Support\TextSearch;
use Domain\Tasks\Dtos\TaskLogLocation;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;

/**
 * Searches task log lines as passages of their task. A high-water line id is fixed on the first call, so lines
 * appended while the search runs never force a restart; then blocks of at most 32 lines the tier's pattern matches,
 * walked by parent task and line id, the order their hits rank in, tier by tier from exact line down to contains.
 *
 * @deprecated
 */
final readonly class TaskLogSearchProvider implements SearchProvider
{
    public const int BLOCK_RECORD_LIMIT = 32;

    private const string TIER = 'tier';

    private const string AFTER_TASK = 'after_task';

    private const string AFTER_LINE = 'after_line';

    private const string HIGH_LIMIT = 'high_water';

    private const array COLUMNS = [
        'id',
        'task_id',
        'task_run_id',
        'run_number',
        'actor_type',
        'actor_id',
        'text',
        'sequence',
        'created_at',
    ];

    public function __construct(
        private TaskLogSearchAccess $access,
        private StatementDeadlineRunner $deadline,
    ) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        $constraints = $this->access->constraints($query->reader);

        if ($constraints->recordIds->hasNoneAllowed()) {
            return SearchBatch::nothing();
        }

        if ($this->isRefreshCandidateQuery($query)) {
            return $this->refresh($query, $constraints);
        }

        if ($query->position === null) {
            return $this->searchFromStart($query, $constraints);
        }

        return $this->scan($query, $query->position, $constraints);
    }

    /**
     * One block of the current tier: certified, since every later line of this tier sorts after these by task and
     * line id, and every other unseen hit sits in a lower tier.
     */
    private function scan(SearchQuery $query, SourcePosition $position, AdmittedConstraint $constraints): SearchBatch
    {
        $tier = ScoreTier::from($position->integer(self::TIER));
        $highLimit = $position->text(self::HIGH_LIMIT);
        $afterTask = $position->text(self::AFTER_TASK);
        $afterLine = $position->text(self::AFTER_LINE);
        $blockSize = max(1, min(self::BLOCK_RECORD_LIMIT, $query->budget->remainingCandidates()));
        $query->budget->chargeCandidates($blockSize);
        $pattern = $tier->likePattern(TextSearch::literal($query->words->text));

        $block = $this->deadline->within($query->budget->remainingMilliseconds(), fn () => $this->lines($constraints)
            ->whereLike('text', $pattern, caseSensitive: false)
            ->where('id', '<=', $highLimit)
            ->afterSearchKey($afterTask, $afterLine)
            ->orderBy('task_id')
            ->orderBy('id')
            ->limit($blockSize)
            ->get(self::COLUMNS));

        $hits = [];

        foreach ($block as $entry) {
            if ($this->fillsPage($hits, $query)) {
                break;
            }

            [$afterTask, $afterLine] = [
                $entry->task_id,
                $entry->id,
            ];

            $matchesTier = $query->words->titleTier($entry->text) === $tier;

            if ($matchesTier) {
                $hits[] = self::hitOf($entry, $tier);
            }
        }

        $examinedWholeBlock = $block->isEmpty() || $afterLine === $block->last()->id;
        $tierFinished = $examinedWholeBlock && $block->count() < $blockSize;
        $nextTier = $tier->nextTitleTier();

        $allTiersFinished = $tierFinished && $nextTier === null;

        if ($allTiersFinished) {
            return SearchBatch::exhausted($highLimit, $hits);
        }

        $next = $this->next($tierFinished, $nextTier, $highLimit, $tier, $afterTask, $afterLine);

        if (! $this->hasHits($hits)) {
            return SearchBatch::scanning($highLimit, $next);
        }

        return SearchBatch::more($highLimit, $hits, $next);
    }

    /**
     * Rereads the held lines in one query, inside the tasks the reader may read now, and answers each that still
     * matches at its current tier.
     */
    private function refresh(RefreshCandidateQuery $query, AdmittedConstraint $constraints): SearchBatch
    {
        $entryIds = array_values(array_filter(array_map(fn ($held) => $held->locationId, $query->candidates)));
        $query->budget()->chargePolicyValidations($entryIds);

        $milliseconds = $query->budget()->remainingMilliseconds();

        $lines = $this->deadline->within($milliseconds, fn () => $this->lines($constraints)
            ->whereKey($entryIds)
            ->get(self::COLUMNS));

        $matches = [];

        foreach ($lines as $entry) {
            $tier = $query->words()->titleTier($entry->text);

            if ($this->hasVisibleMatch($query, $entry, $tier)) {
                $matches[] = self::hitOf($entry, $tier);
            }
        }

        usort($matches, fn (SearchResult $first, SearchResult $second) => $first->compare($second));

        return SearchBatch::refreshed('', $query, $matches);
    }

    /** @phpstan-assert-if-true !=null $tier */
    private function hasVisibleMatch(
        RefreshCandidateQuery $query,
        TaskLogEntry $entry,
        ScoreTier|null $tier = null,
    ): bool {
        return $tier !== null && $this->access->admitsOpen($query->reader, $entry->task_id);
    }

    /**
     * The lines of the tasks the reader may search, limited to the admitted task ids.
     *
     * @return JournalBuilder<TaskLogEntry>
     */
    private function lines(AdmittedConstraint $constraints): JournalBuilder
    {
        $tasks = $constraints->applyTo(Task::query());

        return TaskLogEntry::query()->ofTasksIn($tasks);
    }

    private static function hitOf(TaskLogEntry $entry, ScoreTier $tier): SearchResult
    {
        $entryResource = $entry->asResource();
        $location = TaskLogLocation::of($entry->line);

        return SearchResult::shortened(
            $entryResource->text,
            $location->label(),
            new RecordIdentity(Task::linkType(), $entryResource->taskId),
            $tier,
            $location->location(),
        );
    }

    private static function position(
        ScoreTier $tier,
        string $afterTask,
        string $afterLine,
        string $highLimit,
    ): SourcePosition {
        return SourcePosition::of([
            self::TIER => $tier->value,
            self::AFTER_TASK => $afterTask,
            self::AFTER_LINE => $afterLine,
            self::HIGH_LIMIT => $highLimit,
        ]);
    }

    private function next(
        bool $isFinished,
        ScoreTier|null $nextTier,
        string $highLimit,
        ScoreTier $tier,
        string $afterTask,
        string $afterLine,
    ): SourcePosition {
        if ($isFinished) {
            return self::position($nextTier, '', '', $highLimit);
        }

        return self::position($tier, $afterTask, $afterLine, $highLimit);
    }

    private function searchFromStart(SearchQuery $query, AdmittedConstraint $constraints): SearchBatch
    {
        $highLimit = $this->lines($constraints)->max('id');

        if (! $this->isHighLimitText($highLimit)) {
            return SearchBatch::nothing();
        }

        return $this->scan($query, self::position(ScoreTier::ExactTitle, '', '', $highLimit), $constraints);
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
    private function hasHits(array $hits): bool
    {
        return $hits !== [];
    }

    /** @param  array<array-key, mixed>  $hits */
    private function fillsPage(array $hits, SearchQuery $query): bool
    {
        return count($hits) === $query->pageAllowance;
    }
}
