<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<TaskWait>
 *
 * @method static TaskWaitResolver<TaskWait> & RecordResolver<TaskWait> oneById(string $id)
 * @method static TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait> optionalById(string $id)
 * @method static TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait> manyById(string ...$ids)
 * @method static TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> forDependent(string $dependentId, int $limit)
 * @method static ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> onPrerequisite(string $prerequisiteId, int $limit)
 * @method static ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> forDependents(list<string> $ids)
 * @method static ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>> between(string $dependentId, string $prerequisiteId)
 * @method static TaskWaitResolver<list<string>> prerequisiteIdsFor(list<string> $dependentIds, int $limit)
 * @method static TaskWaitResolver<list<string>> dependentIdsAmong(list<string> $ids)
 * @method static TaskWaitResolver<list<TaskWait>> within(list<string> $ids)
 */
class TaskWaitResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use TaskWaitResolverMakers<T>
     */
    use TaskWaitResolverMakers;

    /**
     * The TaskWait records named waitsOf.
     *
     * @return ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeForDependent(string $dependentId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofDependents([$dependentId])
            ->oldestFirst()
            ->limit($limit));
    }

    /**
     * The TaskWait records named holdersOf.
     *
     * @return ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeOnPrerequisite(string $prerequisiteId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onPrerequisite($prerequisiteId)
            ->oldestFirst()
            ->limit($limit));
    }

    /**
     * The waits of these dependent tasks.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeForDependents(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDependents($ids));
    }

    /**
     * The wait of the dependent on the prerequisite, if there is one.
     *
     * @return ScopedRecordSelection<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeBetween(string $dependentId, string $prerequisiteId): ScopedRecordSelection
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
    protected static function scopePrerequisiteIdsFor(array $dependentIds, int $limit): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readPrerequisiteIdsFor($query, $dependentIds, $limit),
        );
    }

    /**
     * @param  JournalBuilder<TaskWait>  $query
     * @param  list<string>  $dependentIds
     * @return list<string>
     */
    private static function readPrerequisiteIdsFor(JournalBuilder $query, array $dependentIds, int $limit): array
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
    protected static function scopeDependentIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readDependentIdsAmong($query, $ids));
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
    protected static function scopeWithin(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readWithin($query, $ids));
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
