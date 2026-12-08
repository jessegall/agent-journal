<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\Scopes\TaskResolverScopes;
use Exception;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Task records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Task>
 */
class TaskResolver extends ModelResolver
{
    use TaskResolverScopes;

    /**
     * @return class-string<Task>
     */
    public static function modelClass(): string
    {
        return Task::class;
    }

    /**
     * The Task of the id; a missing one is refused by name.
     *
     * @return TaskResolver<Task>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Task of the id, or none.
     *
     * @return TaskResolver<Option<Task>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Task of the ids, in key order; a missing one is refused by name.
     *
     * @return TaskResolver<Collection<int, Task>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    protected static function missing(string $id): Exception
    {
        return TaskMissing::forId($id);
    }

    /**
     * The task with this id, unlocked; none is refused as missing.
     *
     * @return ScopedRecordSelection<Task>
     */
    public static function forId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))
            ->refusing(TaskMissing::forId($id));
    }

    /**
     * The number the task with this id shows.
     *
     * @return TaskResolver<int>
     */
    public static function numberFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNumberFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     */
    private static function readNumberFor(JournalBuilder $query, string $id): int
    {
        return (int) $query->whereKey($id)->value('number');
    }

    /**
     * The task with this journal number.
     *
     * @return ScopedRecordSelection<Task>
     */
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * How many tasks finished since the moment.
     *
     * @return TaskResolver<int>
     */
    public static function finishedCountSince(CarbonImmutable $since): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readFinishedCountSince($query, $since));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     */
    private static function readFinishedCountSince(JournalBuilder $query, CarbonImmutable $since): int
    {
        return $query->finishedSince($since)->count();
    }

    /**
     * The blocked tasks, the longest blocked first, at most the limit.
     *
     * @return ScopedRecordSelection<Task>
     */
    public static function blockedLongestFirst(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->blockedLongestFirst()->limit($limit));
    }

    /**
     * The tasks that match the search and states, by id.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task>
     */
    public static function listed(string|null $search, array $states): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * The tasks the subquery selects that match the search and states, by id.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task>
     */
    public static function listedAmong(QueryBuilder $ids, string|null $search, array $states): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongSelectedIds($ids)
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * The tasks the subquery does not select that match the search and states, by id.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task>
     */
    public static function listedOutside(QueryBuilder $ids, string|null $search, array $states): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->outsideSelectedIds($ids)
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * These held tasks that match the search and states, by id.
     *
     * @param  list<string>  $ids
     * @param  list<TaskStatus>  $states
     * @return ScopedRecordSelection<Task>
     */
    public static function listedHeld(array $ids, string|null $search, array $states): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongIds($ids)
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * The status of each of these tasks, by id, oldest first; an id with no task is left out.
     *
     * @param  list<string>  $ids
     * @return TaskResolver<array<string, TaskStatus>>
     */
    public static function statusesById(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readStatusesById($query, $ids));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @param  list<string>  $ids
     * @return array<string, TaskStatus>
     */
    private static function readStatusesById(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->oldestFirst()->pluck('status', 'id')->all();
    }

    /**
     * Which of these ids name a task.
     *
     * @param  list<string>  $ids
     * @return TaskResolver<list<string>>
     */
    public static function existingIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readExistingIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readExistingIdsAmong(JournalBuilder $query, array $ids): array
    {
        return array_values(array_map(strval(...), $query->whereKey($ids)->pluck('id')->all()));
    }
}
