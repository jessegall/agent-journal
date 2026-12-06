<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\Generated\TaskStartWaitResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskStartWait records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskStartWaitResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TaskStartWait>
 *
 * @method static ScopedRecords<TaskStartWait, TaskStartWaitResolver<TaskStartWait> & RecordResolver<TaskStartWait>, TaskStartWaitResolver<Option<TaskStartWait>> & OptionResolver<TaskStartWait>, TaskStartWaitResolver<Collection<int, TaskStartWait>> & CollectionResolver<TaskStartWait>, TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>> & PaginatorResolver<TaskStartWait>> openFor(string $taskId)
 */
class TaskStartWaitResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use TaskStartWaitResolverMakers<T>
     */
    use TaskStartWaitResolverMakers;

    /**
     * The wait locked for a review, whichever agent keeps it: a review reads the truth again and decides nothing for
     * the agent, so the change that set it off may come from anyone.
     *
     * @return TaskStartWaitResolver<TaskStartWait>
     */
    public static function lockedForReview(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForReview($query, $id));
    }

    /**
     * @param  JournalBuilder<TaskStartWait>  $query
     */
    private static function readLockedForReview(JournalBuilder $query, string $id): TaskStartWait
    {
        return $query->locked()->acrossActors()->whereKey($id)->firstOr(
            ModelMissing::throwing()->for(TaskStartWait::class, $id),
        );
    }

    /**
     * The task's start waits that are still open.
     *
     * @return ScopedRecords<TaskStartWait, TaskStartWaitResolver<TaskStartWait> & RecordResolver<TaskStartWait>, TaskStartWaitResolver<Option<TaskStartWait>> & OptionResolver<TaskStartWait>, TaskStartWaitResolver<Collection<int, TaskStartWait>> & CollectionResolver<TaskStartWait>, TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>> & PaginatorResolver<TaskStartWait>>
     */
    protected static function scopeOpenFor(string $taskId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->openFor($taskId));
    }
}
