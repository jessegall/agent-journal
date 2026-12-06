<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Resolver\ModelResolver;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\Generated\TaskResolverMakers;
use Exception;

/**
 * The Task records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Task>
 */
class TaskResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use TaskResolverMakers<T>
     */
    use TaskResolverMakers;

    protected static function missing(string $id): Exception
    {
        return TaskMissing::forId($id);
    }
}
