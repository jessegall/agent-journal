<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of TaskResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait TaskResolverIdeSupport
{
    /**
     * @return class-string<Task>
     */
    public static function modelClass(): string
    {
        return Task::class;
    }

    /**
     * The Task of the id; a missing one is refused by name.
     *
     * @return TaskResolver<Task>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Task of the id, or none.
     *
     * @return TaskResolver<Option<Task>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Task of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return TaskResolver<Collection<int, Task>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
