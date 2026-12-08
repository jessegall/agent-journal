<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\Concerns\TaskResolverIdeSupport;
use Domain\Tasks\Resolvers\Scopes\TaskResolverScopes;
use Exception;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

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
    use TaskResolverIdeSupport;
    use TaskResolverScopes;

    protected static function missing(string $id): Exception
    {
        return TaskMissing::forId($id);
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
     * The task with this journal number.
     *
     * @return ScopedRecordSelection<Task>
     */
    public static function numbered(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }
}
