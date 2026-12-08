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
}
