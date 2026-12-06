<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<TaskStartWait>
 *
 * @method static TaskStartWaitResolver<TaskStartWait> & RecordResolver<TaskStartWait> oneById(string $id)
 * @method static TaskStartWaitResolver<Option<TaskStartWait>> & OptionResolver<TaskStartWait> optionalById(string $id)
 * @method static TaskStartWaitResolver<Collection<int, TaskStartWait>> & CollectionResolver<TaskStartWait> manyById(string ...$ids)
 * @method static TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>> & PaginatorResolver<TaskStartWait> pageById(RecordPage $page, string ...$ids)
 * @method static TaskStartWaitResolver<TaskStartWait> forAnyoneWithId(string $id)
 * @method static ScopedRecordSelection<TaskStartWait, TaskStartWaitResolver<TaskStartWait> & RecordResolver<TaskStartWait>, TaskStartWaitResolver<Option<TaskStartWait>> & OptionResolver<TaskStartWait>, TaskStartWaitResolver<Collection<int, TaskStartWait>> & CollectionResolver<TaskStartWait>, TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>> & PaginatorResolver<TaskStartWait>> openFor(string $taskId)
 */
class TaskStartWaitResolver extends ModelResolver implements SubjectResolver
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
     * @return ScopedRecordSelection<TaskStartWait, TaskStartWaitResolver<TaskStartWait> & RecordResolver<TaskStartWait>, TaskStartWaitResolver<Option<TaskStartWait>> & OptionResolver<TaskStartWait>, TaskStartWaitResolver<Collection<int, TaskStartWait>> & CollectionResolver<TaskStartWait>, TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>> & PaginatorResolver<TaskStartWait>>
     */
    protected static function scopeOpenFor(string $taskId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->openFor($taskId));
    }
}
