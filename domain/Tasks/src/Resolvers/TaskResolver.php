<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\Support\TaskListQuery;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Task records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Task>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method TaskResolver<T> byId(string $id)
 * @method TaskResolver<T> byIds(list<string> $ids)
 * @method TaskResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method TaskResolver<T> ignoringMissing()
 * @method TaskResolver<T> listedBy(TaskListQuery $list)
 * @method TaskResolver<T> checkedByProcessRun(string $runId)
 * @method TaskResolver<T> hasRun(string $runId)
 * @method TaskResolver<T> blockedShown()
 * @method TaskResolver<T> finishedSince(CarbonImmutable $since)
 * @method TaskResolver<T> changedBetween(CarbonImmutable $from, CarbonImmutable $until)
 * @method TaskResolver<T> numberedInJournal(int $number)
 * @method TaskResolver<T> withReference(string|int $reference)
 * @method TaskResolver<T> oldestFirst()
 * @method TaskResolver<T> newestFirst()
 * @method TaskResolver<T> acrossProjects()
 * @method TaskResolver<T> createdBefore(CarbonImmutable $moment)
 * @method TaskResolver<T> createdAfter(CarbonImmutable $moment)
 * @method TaskResolver<T> updatedSince(CarbonImmutable $moment)
 * @method TaskResolver<T> ofNumberGroup(string $numberGroupId)
 * @method TaskResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class TaskResolver extends ModelResolver
{
    /**
     * @return class-string<Task>
     */
    public static function modelClass(): string
    {
        return Task::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return TaskResolver<Task>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return TaskResolver<Option<Task>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return TaskResolver<Collection<int, Task>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return TaskResolver<LengthAwarePaginator<int, Task>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The refusal of an id no Task has.
     */
    protected static function missing(string $id): Exception
    {
        return TaskMissing::forId($id);
    }
}
