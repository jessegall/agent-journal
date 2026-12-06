<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\Generated\TaskResolverMakers;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Task records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Task>
 *
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> forId(string $id)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> byId(string $id)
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

    /**
     * The task with this id, unlocked; none is refused as missing.
     *
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeForId(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))
            ->refusing(TaskMissing::forId($id));
    }

    /**
     * The task read under its row lock, for a change that must happen once.
     *
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeById(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))
            ->refusing(TaskMissing::forId($id));
    }
}
