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
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDependents([$dependentId])->oldestFirst()->limit($limit));
    }

    /**
     * The TaskWait records named holdersOf.
     *
     * @return ScopedRecords<TaskWait, TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>, TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>, TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>, TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>>
     */
    protected static function scopeHoldersOf(string $prerequisiteId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onPrerequisite($prerequisiteId)->oldestFirst()->limit($limit));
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
        return self::withScope(static fn (JournalBuilder $query) => $query->ofDependents([$dependentId])->onPrerequisite($prerequisiteId));
    }
}
