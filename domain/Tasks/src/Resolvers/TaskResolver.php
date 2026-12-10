<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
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
 *
 * @method TaskResolver<T> byId(string $id)
 * @method TaskResolver<T> byIds(list<string> $ids)
 * @method TaskResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method TaskResolver<T> ignoringMissing()
 */
class TaskResolver extends ModelResolver
{
    use TaskResolverIdeSupport;
    use TaskResolverScopes;

    protected static function missing(string $id): Exception
    {
        return TaskMissing::forId($id);
    }
}
