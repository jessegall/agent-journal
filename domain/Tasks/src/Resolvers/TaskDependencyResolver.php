<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Models\TaskDependency;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskDependency records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TaskDependency>
 *
 * @method TaskDependencyResolver<TaskDependency> one(string $id)
 * @method TaskDependencyResolver<Option<TaskDependency>> option(string $id)
 * @method TaskDependencyResolver collection(string ...$ids)
 * @method TaskDependencyResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forDependents(list $ids)
 * @method TaskDependencyResolver<list<string>> prerequisiteIdsFor(list $dependentIds, int $limit)
 * @method TaskDependencyResolver<list<string>> dependentIdsAmong(list $ids)
 * @method TaskDependencyResolver<list<TaskDependency>> within(list $ids)
 *
 * @phpstan-method TaskDependencyResolver<Collection<int, TaskDependency>> collection(string ...$ids)
 * @phpstan-method TaskDependencyResolver<LengthAwarePaginator<int, TaskDependency>> paginator(RecordPage $page, string ...$ids)
 */
class TaskDependencyResolver extends ModelResolver
{
    /**
     * @return class-string<TaskDependency>
     */
    public static function modelClass(): string
    {
        return TaskDependency::class;
    }

    /**
     * The waits of these dependent tasks.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<TaskDependency>
     */
    protected static function scopeForDependents(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDependents($ids));
    }

    /**
     * The ids of the tasks the given tasks wait on directly, at most limit of them.
     *
     * @param  list<string>  $dependentIds
     * @return TaskDependencyResolver<list<string>>
     */
    protected static function scopePrerequisiteIdsFor(array $dependentIds, int $limit): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readPrerequisiteIdsFor($query, $dependentIds, $limit),
        );
    }

    /**
     * @param  JournalBuilder<TaskDependency>  $query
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
     * @return TaskDependencyResolver<list<string>>
     */
    protected static function scopeDependentIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readDependentIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<TaskDependency>  $query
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
     * @return TaskDependencyResolver<list<TaskDependency>>
     */
    protected static function scopeWithin(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readWithin($query, $ids));
    }

    /**
     * @param  JournalBuilder<TaskDependency>  $query
     * @param  list<string>  $ids
     * @return list<TaskDependency>
     */
    private static function readWithin(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $among = array_flip($ids);

        $waits = $query->ofDependents($ids)->get();

        $within = array_filter($waits->all(), fn (TaskDependency $wait) => isset($among[$wait->prerequisite_task_id]));

        return array_values($within);
    }
}
