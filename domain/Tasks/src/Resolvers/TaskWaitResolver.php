<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Resolvers\Generated\TaskWaitResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskWait records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskWaitResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TaskWait>
 *
 * @method static ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> waitsOf(string $dependentId, int $limit)
 * @method static ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> holdersOf(string $prerequisiteId, int $limit)
 * @method static ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> waitsOfTasks(list<string> $dependentIds)
 * @method static ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> between(string $dependentId, string $prerequisiteId)
 */
class TaskWaitResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use TaskWaitResolverMakers<T>
     */
    use TaskWaitResolverMakers;

    /**
     * The TaskWait records named waitsOf.
     *
     * @return ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeWaitsOf(string $dependentId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofDependents([$dependentId])
            ->oldestFirst()
            ->limit($limit));
    }

    /**
     * The TaskWait records named holdersOf.
     *
     * @return ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeHoldersOf(string $prerequisiteId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onPrerequisite($prerequisiteId)
            ->oldestFirst()
            ->limit($limit));
    }

    /**
     * The TaskWait records named waitsOfTasks.
     *
     * @param  list<string>  $dependentIds
     * @return ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeWaitsOfTasks(array $dependentIds): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDependents($dependentIds));
    }

    /**
     * The wait of the dependent on the prerequisite, if there is one.
     *
     * @return ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeBetween(string $dependentId, string $prerequisiteId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofDependents([$dependentId])
            ->onPrerequisite($prerequisiteId));
    }

    /**
     * The ids of the tasks the given tasks wait on directly, at most limit of them.
     *
     * @param  list<string>  $dependentIds
     * @return TaskWaitResolver<list<string>>
     */
    public static function prerequisiteIdsOf(array $dependentIds, int $limit): self
    {
        return new self(
            static fn (JournalBuilder $query) => self::readPrerequisiteIdsOf($query, $dependentIds, $limit),
        );
    }

    /**
     * @param  JournalBuilder<TaskWait>  $query
     * @param  list<string>  $dependentIds
     * @return list<string>
     */
    private static function readPrerequisiteIdsOf(JournalBuilder $query, array $dependentIds, int $limit): array
    {
        $ids = $query
            ->ofDependents($dependentIds)
            ->onePerPrerequisite()
            ->limit($limit)
            ->pluck('prerequisite_task_id');

        $prerequisiteIds = array_map(strval(...), $ids->all());

        return array_values($prerequisiteIds);
    }

    /**
     * The given tasks that wait on any task.
     *
     * @param  list<string>  $ids
     * @return TaskWaitResolver<list<string>>
     */
    public static function dependentIdsAmong(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readDependentIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<TaskWait>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readDependentIdsAmong(JournalBuilder $query, array $ids): array
    {
        $waiting = $query
            ->ofDependents($ids)
            ->onePerDependent()
            ->pluck('dependent_task_id');

        $dependentIds = array_map(strval(...), $waiting->all());

        return array_values($dependentIds);
    }

    /**
     * The waits among these tasks only: both the task that waits and the task it waits on are among them.
     *
     * @param  list<string>  $ids
     * @return TaskWaitResolver<list<TaskWait>>
     */
    public static function within(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readWithin($query, $ids));
    }

    /**
     * @param  JournalBuilder<TaskWait>  $query
     * @param  list<string>  $ids
     * @return list<TaskWait>
     */
    private static function readWithin(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $among = array_flip($ids);

        $waits = $query->ofDependents($ids)->get();

        $within = array_filter($waits->all(), fn (TaskWait $wait) => isset($among[$wait->prerequisite_task_id]));

        return array_values($within);
    }
}
