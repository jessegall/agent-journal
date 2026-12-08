<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\Scopes\TaskDependencyResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskDependency records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TaskDependency>
 */
class TaskDependencyResolver extends ModelResolver
{
    use TaskDependencyResolverScopes;

    /**
     * @return class-string<TaskDependency>
     */
    public static function modelClass(): string
    {
        return TaskDependency::class;
    }

    /**
     * The TaskDependency of the id; a missing one is refused by name.
     *
     * @return TaskDependencyResolver<TaskDependency>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The TaskDependency of the id, or none.
     *
     * @return TaskDependencyResolver<Option<TaskDependency>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every TaskDependency of the ids, in key order; a missing one is refused by name.
     *
     * @return TaskDependencyResolver<Collection<int, TaskDependency>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The waits of these dependent tasks.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<TaskDependency>
     */
    public static function forDependents(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDependents($ids));
    }

    /**
     * The ids of the tasks the given tasks wait on directly, at most limit of them.
     *
     * @param  list<string>  $dependentIds
     * @return TaskDependencyResolver<list<string>>
     */
    public static function prerequisiteIdsFor(array $dependentIds, int $limit): self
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
    public static function dependentIdsAmong(array $ids): self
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
    public static function amongTasks(array $ids): self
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
        if (! self::hasRecordIds($ids)) {
            return [];
        }

        $among = array_flip($ids);

        $waits = $query->ofDependents($ids)->get();

        $within = array_filter($waits->all(), fn (TaskDependency $wait) => isset($among[$wait->prerequisite_task_id]));

        return array_values($within);
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private static function hasRecordIds(array $ids): bool
    {
        return $ids !== [];
    }
}
