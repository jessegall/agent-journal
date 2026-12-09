<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\Concerns\TaskResolverIdeSupport;
use Domain\Tasks\Resolvers\Scopes\TaskResolverScopes;
use Exception;

/**
 * The Task records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Task>
 */
class TaskResolver extends ModelResolver
{
    use TaskResolverIdeSupport;
    use TaskResolverScopes;

    protected static function missing(string $id): Exception
    {
        return TaskMissing::forId($id);
    }

    /**
     * The task with this id, unlocked; none is refused as missing.
     *
     * @return ScopedRecordSelection<Task>
     */
    public static function forId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))
            ->refusing(TaskMissing::forId($id));
    }
}
