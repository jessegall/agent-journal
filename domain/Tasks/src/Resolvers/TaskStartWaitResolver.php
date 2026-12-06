<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Projects\Exceptions\ModelMissing;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Models\TaskStartWait;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskStartWait records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TaskStartWait>
 *
 * @method TaskStartWaitResolver one(string $id)
 * @method TaskStartWaitResolver option(string $id)
 * @method TaskStartWaitResolver collection(string ...$ids)
 * @method TaskStartWaitResolver paginator(RecordPage $page, string ...$ids)
 * @method TaskStartWaitResolver forAnyoneWithId(string $id)
 * @method ScopedRecordSelection openFor(string $taskId)
 */
class TaskStartWaitResolver extends ModelResolver
{
    /**
     * @return class-string<TaskStartWait>
     */
    public static function modelClass(): string
    {
        return TaskStartWait::class;
    }

    /**
     * The wait locked for a review, whichever agent keeps it: a review reads the truth again and decides nothing for
     * the agent, so the change that set it off may come from anyone.
     *
     * @return TaskStartWaitResolver<TaskStartWait>
     */
    protected static function scopeForAnyoneWithId(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForAnyoneWithId($query, $id));
    }

    /**
     * @param  JournalBuilder<TaskStartWait>  $query
     */
    private static function readForAnyoneWithId(JournalBuilder $query, string $id): TaskStartWait
    {
        return $query->acrossActors()->whereKey($id)->firstOr(
            ModelMissing::throwing()->for(TaskStartWait::class, $id),
        );
    }

    /**
     * The task's start waits that are still open.
     *
     * @return ScopedRecordSelection<TaskStartWait>
     */
    protected static function scopeOpenFor(string $taskId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->openFor($taskId));
    }
}
