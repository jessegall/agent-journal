<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\Generated\TaskStartWaitResolverMakers;

/**
 * The TaskStartWait records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskStartWaitResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TaskStartWait>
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
}
