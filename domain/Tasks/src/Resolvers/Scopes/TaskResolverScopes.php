<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Tasks\Dtos\Support\TaskListQuery;
use Domain\Tasks\Support\OrderedRecordIdList;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * The scopes of TaskResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait TaskResolverScopes
{
    /**
     * Reads list (TaskListQuery) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LISTED_BY = self::scopeListedBy(...);

    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CHECKED_BY_PROCESS_RUN = self::scopeCheckedByProcessRun(...);

    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HAS_RUN = self::scopeHasRun(...);

    /**
     * Reads pattern (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BRIEF_LIKE = self::scopeBriefLike(...);

    /**
     * Reads ids (QueryBuilder) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AMONG_SELECTED_IDS = self::scopeAmongSelectedIds(...);

    /**
     * Reads ids (QueryBuilder) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OUTSIDE_SELECTED_IDS = self::scopeOutsideSelectedIds(...);

    /**
     * Reads creator (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure MADE_BY = self::scopeMadeBy(...);

    public const Closure OLDEST_MADE_FIRST = self::scopeOldestMadeFirst(...);

    /**
     * Reads from (CarbonImmutable) and until (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BETWEEN = self::scopeCreatedBetween(...);

    public const Closure UNFINISHED = self::scopeUnfinished(...);

    /**
     * Reads ids (OrderedRecordIdList) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_LISTED_ORDER = self::scopeInListedOrder(...);

    public const Closure OPEN = self::scopeOpen(...);

    public const Closure BLOCKED_LONGEST_FIRST = self::scopeBlockedLongestFirst(...);

    public const Closure BLOCKED_SHOWN = self::scopeBlockedShown(...);

    /**
     * Reads since (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FINISHED_SINCE = self::scopeFinishedSince(...);

    public const Closure FINISHED = self::scopeFinished(...);

    /**
     * Reads title (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_TITLE = self::scopeWithTitle(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AMONG_IDS = self::scopeAmongIds(...);

    /**
     * Reads search (string|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure MATCHING = self::scopeMatching(...);

    /**
     * Reads states (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_STATES = self::scopeInStates(...);

    /**
     * Reads from (CarbonImmutable) and until (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CHANGED_BETWEEN = self::scopeChangedBetween(...);

    /**
     * Reads number (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NUMBERED_IN_JOURNAL = self::scopeNumberedInJournal(...);

    /**
     * Reads reference (int|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_REFERENCE = self::scopeWithReference(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeListedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, TaskListQuery $list) => $query->listedBy($list), $input->list);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCheckedByProcessRun(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->checkedByProcessRun($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHasRun(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->hasRun($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeBriefLike(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $pattern) => $query->briefLike($pattern), $input->pattern);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAmongSelectedIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->amongSelectedIds($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOutsideSelectedIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->outsideSelectedIds($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeMadeBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $creator) => $query->madeBy($creator), $input->creator);
    }

    public static function scopeOldestMadeFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestMadeFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBetween(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->createdBetween($from, $until), $input->from, $input->until);
    }

    public static function scopeUnfinished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInListedOrder(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, OrderedRecordIdList $ids) => $query->inListedOrder($ids), $input->ids);
    }

    public static function scopeOpen(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->open());
    }

    public static function scopeBlockedLongestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->blockedLongestFirst());
    }

    public static function scopeBlockedShown(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->blockedShown());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFinishedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->finishedSince($since), $input->since);
    }

    public static function scopeFinished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->finished());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithTitle(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $title) => $query->withTitle($title), $input->title);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAmongIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->amongIds($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeMatching(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $search = null) => $query->matching($search), $input->search);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInStates(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $states) => $query->inStates($states), $input->states);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeChangedBetween(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->changedBetween($from, $until), $input->from, $input->until);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNumberedInJournal(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $input->number);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithReference(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $input->reference);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public static function scopeAcrossProjects(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function listedBy(TaskListQuery $list): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, TaskListQuery $list) => $query->listedBy($list), $list));
    }

    public function checkedByProcessRun(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->checkedByProcessRun($runId), $runId));
    }

    public function hasRun(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->hasRun($runId), $runId));
    }

    public function briefLike(string $pattern): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $pattern) => $query->briefLike($pattern), $pattern));
    }

    public function amongSelectedIds(Builder $ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->amongSelectedIds($ids), $ids));
    }

    public function outsideSelectedIds(Builder $ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->outsideSelectedIds($ids), $ids));
    }

    public function madeBy(ActorReference $creator): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $creator) => $query->madeBy($creator), $creator));
    }

    public function oldestMadeFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestMadeFirst()));
    }

    public function createdBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->createdBetween($from, $until), $from, $until));
    }

    public function unfinished(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished()));
    }

    public function inListedOrder(OrderedRecordIdList $ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, OrderedRecordIdList $ids) => $query->inListedOrder($ids), $ids));
    }

    public function open(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->open()));
    }

    public function blockedLongestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->blockedLongestFirst()));
    }

    public function blockedShown(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->blockedShown()));
    }

    public function finishedSince(CarbonImmutable $since): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->finishedSince($since), $since));
    }

    public function finished(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->finished()));
    }

    public function withTitle(string $title): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $title) => $query->withTitle($title), $title));
    }

    public function amongIds(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->amongIds($ids), $ids));
    }

    public function matching(string|null $search = null): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string|null $search = null) => $query->matching($search), $search));
    }

    public function inStates(array $states): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $states) => $query->inStates($states), $states));
    }

    public function changedBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->changedBetween($from, $until), $from, $until));
    }

    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $number));
    }

    public function withReference(int|string $reference): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $reference));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
    }

    public function inProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $projectId));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }
}
