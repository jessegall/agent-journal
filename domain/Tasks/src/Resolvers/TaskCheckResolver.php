<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\TargetResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements TargetResolver<TaskCheck>
 *
 * @method TaskCheckResolver oneById(string $id)
 * @method TaskCheckResolver optionalById(string $id)
 * @method TaskCheckResolver manyById(string ...$ids)
 * @method TaskCheckResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection pageFor(string $taskId, string|null $afterId, int $limit)
 * @method ScopedRecordSelection forProcessRun(string $runId)
 */
class TaskCheckResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use TaskCheckResolverMakers<T>
     */
    use TaskCheckResolverMakers;

    /**
     * At most limit of the task's checks after the check id, newest first.
     *
     * @return ScopedRecordSelection<TaskCheck, TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>, TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>, TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>, TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>>
     */
    protected static function scopePageFor(string $taskId, string|null $afterId, int $limit): ScopedRecordSelection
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
     * @return ScopedRecordSelection<TaskCheck, TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>, TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>, TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>, TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>>
     */
    protected static function scopeForProcessRun(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($runId));
    }
}
