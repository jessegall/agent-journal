<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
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
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> numbered(int $number)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> blockedLongestFirst(int $limit)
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

    /**
     * The tasks the actor made in the time given, oldest first, as far as the reader may see them.
     *
     * @return TaskResolver<list<Task>>
     */
    public static function madeByDuring(ActorReference $creator, CarbonImmutable $from, CarbonImmutable $until, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readMadeByDuring($query, $creator, $from, $until, $limit));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @return list<Task>
     */
    private static function readMadeByDuring(JournalBuilder $query, ActorReference $creator, CarbonImmutable $from, CarbonImmutable $until, int $limit): array
    {
        $tasks = $query
            ->madeBy($creator)
            ->createdBetween($from, $until)
            ->oldestMadeFirst()
            ->limit($limit)
            ->get();

        return array_values($tasks->all());
    }

    /**
     * The tasks with these ids, each with the columns a list of waits shows, by id; an id with no task is left out.
     *
     * @param  list<string>  $ids
     * @return TaskResolver<array<string, Task>>
     */
    public static function forIds(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readForIds($query, $ids));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @param  list<string>  $ids
     * @return array<string, Task>
     */
    private static function readForIds(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $distinct = array_unique($ids);
        $unique = array_values($distinct);

        // Whole rows, as each one is read through its Resource.
        return $query->whereKey($unique)->get()->keyBy('id')->all();
    }

    /**
     * The number the task with this id shows.
     *
     * @return TaskResolver<int>
     */
    public static function numberOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNumberOf($query, $id));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     */
    private static function readNumberOf(JournalBuilder $query, string $id): int
    {
        return (int) $query->whereKey($id)->value('number');
    }

    /**
     * The task with this journal number.
     *
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeNumbered(int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numberedInJournal($number));
    }

    /**
     * How many tasks finished since the moment.
     *
     * @return TaskResolver<int>
     */
    public static function finishedCountSince(CarbonImmutable $since): self
    {
        return new self(static fn (JournalBuilder $query) => self::readFinishedCountSince($query, $since));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     */
    private static function readFinishedCountSince(JournalBuilder $query, CarbonImmutable $since): int
    {
        return $query->finishedSince($since)->count();
    }

    /**
     * The blocked tasks, the longest blocked first, at most the limit.
     *
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeBlockedLongestFirst(int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->blockedLongestFirst()->limit($limit));
    }

    /**
     * The project id of each of these tasks, by task id.
     *
     * @param  list<string>  $ids
     * @return TaskResolver<array<string, string>>
     */
    public static function projectIdsOf(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readProjectIdsOf($query, $ids));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readProjectIdsOf(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->pluck('project_id', 'id')->all();
    }
}
