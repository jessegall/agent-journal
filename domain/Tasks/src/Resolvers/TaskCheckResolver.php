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
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Resolvers\Generated\TaskCheckResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskCheckResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TaskCheck>
 *
 * @method static ScopedRecords<TaskCheck, TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>, TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>, TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>, TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>> pageOf(string $taskId, string|null $afterId, int $limit)
 * @method static ScopedRecords<TaskCheck, TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>, TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>, TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>, TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>> forProcessRun(string $runId)
 */
class TaskCheckResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use TaskCheckResolverMakers<T>
     */
    use TaskCheckResolverMakers;

    /**
     * At most limit of the task's checks after the check id, newest first.
     *
     * @return ScopedRecords<TaskCheck, TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>, TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>, TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>, TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>>
     */
    protected static function scopePageOf(string $taskId, string|null $afterId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofTask($taskId)
            ->olderThan($afterId)
            ->newestFirst()
            ->limit($limit));
    }

    /**
     * The check bound to the process run, if any.
     *
     * @return ScopedRecords<TaskCheck, TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>, TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>, TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>, TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>>
     */
    protected static function scopeForProcessRun(string $runId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($runId));
    }
}
