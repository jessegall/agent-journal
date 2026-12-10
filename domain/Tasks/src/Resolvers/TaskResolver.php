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
use PhpOption\Option;
use Illuminate\Support\Collection;
use Domain\Tasks\Dtos\Support\TaskListQuery;
use Carbon\CarbonImmutable;

/**
 * The Task records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Task>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static TaskResolver<Task> one(string $id)
 * @method static TaskResolver<Option<Task>> option(string $id)
 * @method static TaskResolver<Collection<int, Task>> collection(string|iterable ...$ids)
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
    protected static function missing(string $id): Exception
    {
        return TaskMissing::forId($id);
    }
}
