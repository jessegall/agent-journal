<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Tasks\Support\OrderedRecordIdList;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * The scopes of TaskResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait TaskResolverScopes
{
    public const Closure CHECKED_BY_PROCESS_RUN = self::scopeCheckedByProcessRun(...);

    public const Closure HAS_RUN = self::scopeHasRun(...);

    public const Closure HAS_START_WAIT = self::scopeHasStartWait(...);

    public const Closure HAS_START_WAIT_FOR_REVIEW = self::scopeHasStartWaitForReview(...);

    public const Closure BRIEF_LIKE = self::scopeBriefLike(...);

    public const Closure AMONG_SELECTED_IDS = self::scopeAmongSelectedIds(...);

    public const Closure OUTSIDE_SELECTED_IDS = self::scopeOutsideSelectedIds(...);

    public const Closure MADE_BY = self::scopeMadeBy(...);

    public const Closure OLDEST_MADE_FIRST = self::scopeOldestMadeFirst(...);

    public const Closure CREATED_BETWEEN = self::scopeCreatedBetween(...);

    public const Closure UNFINISHED = self::scopeUnfinished(...);

    public const Closure IN_LISTED_ORDER = self::scopeInListedOrder(...);

    public const Closure OPEN = self::scopeOpen(...);

    public const Closure BLOCKED_LONGEST_FIRST = self::scopeBlockedLongestFirst(...);

    public const Closure FINISHED_SINCE = self::scopeFinishedSince(...);

    public const Closure FINISHED = self::scopeFinished(...);

    public const Closure WITH_TITLE = self::scopeWithTitle(...);

    public const Closure AMONG_IDS = self::scopeAmongIds(...);

    public const Closure MATCHING = self::scopeMatching(...);

    public const Closure IN_STATES = self::scopeInStates(...);

    public const Closure NUMBERED_IN_JOURNAL = self::scopeNumberedInJournal(...);

    public const Closure WITH_REFERENCE = self::scopeWithReference(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCheckedByProcessRun(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->checkedByProcessRun($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHasRun(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->hasRun($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHasStartWait(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $waitId, ActorReference $actor) => $query->hasStartWait($waitId, $actor), $input->waitId, $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHasStartWaitForReview(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $waitId) => $query->hasStartWaitForReview($waitId), $input->waitId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeBriefLike(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $pattern) => $query->briefLike($pattern), $input->pattern);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAmongSelectedIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->amongSelectedIds($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOutsideSelectedIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->outsideSelectedIds($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeMadeBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $creator) => $query->madeBy($creator), $input->creator);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestMadeFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestMadeFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBetween(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->createdBetween($from, $until), $input->from, $input->until);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnfinished(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInListedOrder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, OrderedRecordIdList $ids) => $query->inListedOrder($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOpen(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->open());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeBlockedLongestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->blockedLongestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFinishedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->finishedSince($since), $input->since);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFinished(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->finished());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithTitle(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $title) => $query->withTitle($title), $input->title);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAmongIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->amongIds($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeMatching(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $search) => $query->matching($search), $input->search);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInStates(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $states) => $query->inStates($states), $input->states);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNumberedInJournal(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $input->number);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithReference(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $input->reference);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossProjects(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
