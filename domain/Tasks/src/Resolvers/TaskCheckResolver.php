<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Models\TaskCheck;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskCheck records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TaskCheck>
 *
 * @method TaskCheckResolver one(string $id)
 * @method TaskCheckResolver option(string $id)
 * @method TaskCheckResolver collection(string ...$ids)
 * @method TaskCheckResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection pageFor(string $taskId, string|null $afterId, int $limit)
 * @method ScopedRecordSelection forProcessRun(string $runId)
 */
class TaskCheckResolver extends ModelResolver
{
    /**
     * @return class-string<TaskCheck>
     */
    public static function modelClass(): string
    {
        return TaskCheck::class;
    }

    /**
     * At most limit of the task's checks after the check id, newest first.
     *
     * @return ScopedRecordSelection<TaskCheck>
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
     * @return ScopedRecordSelection<TaskCheck>
     */
    protected static function scopeForProcessRun(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($runId));
    }
}
