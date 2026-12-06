<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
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
}
