<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\Scopes\TaskDependencyResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskDependency records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TaskDependency>
 */
class TaskDependencyResolver extends ModelResolver
{
    use TaskDependencyResolverScopes;

    /**
     * @return class-string<TaskDependency>
     */
    public static function modelClass(): string
    {
        return TaskDependency::class;
    }

    /**
     * The TaskDependency of the id; a missing one is refused by name.
     *
     * @return TaskDependencyResolver<TaskDependency>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The TaskDependency of the id, or none.
     *
     * @return TaskDependencyResolver<Option<TaskDependency>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every TaskDependency of the ids, in key order; a missing one is refused by name.
     *
     * @return TaskDependencyResolver<Collection<int, TaskDependency>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
