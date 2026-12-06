<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\Generated\TaskResolverMakers;
use Exception;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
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
 * @implements SubjectResolver<Task>
 *
 * @method static TaskResolver<Task> & RecordResolver<Task> oneById(string $id)
 * @method static TaskResolver<Option<Task>> & OptionResolver<Task> optionalById(string $id)
 * @method static TaskResolver<Collection<int, Task>> & CollectionResolver<Task> manyById(string ...$ids)
 * @method static TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> forId(string $id)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> byId(string $id)
 * @method static TaskResolver<list<Task>> madeByDuring(ActorReference $creator, CarbonImmutable $from, CarbonImmutable $until, int $limit)
 * @method static TaskResolver<array<string, Task>> forIds(list<string> $ids)
 * @method static TaskResolver<int> numberOf(string $id)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> numbered(int $number)
 * @method static TaskResolver<int> finishedCountSince(CarbonImmutable $since)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> blockedLongestFirst(int $limit)
 * @method static TaskResolver<array<string, string>> projectIdsOf(list<string> $ids)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> listed(string|null $search, list<TaskStatus> $states)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> listedAmong(QueryBuilder $ids, string|null $search, list<TaskStatus> $states)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> listedOutside(QueryBuilder $ids, string|null $search, list<TaskStatus> $states)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> listedHeld(list<string> $ids, string|null $search, list<TaskStatus> $states)
 * @method static ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>> keyShared(string $id)
 * @method static TaskResolver<array<string, TaskStatus>> statusesById(list<string> $ids)
 * @method static TaskResolver<list<string>> existingIdsAmong(list<string> $ids)
 */
class TaskResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeMadeByDuring(
        ActorReference $creator,
        CarbonImmutable $from,
        CarbonImmutable $until,
        int $limit,
    ): self {
        return new self(
            static fn (JournalBuilder $query) => self::readMadeByDuring($query, $creator, $from, $until, $limit),
        );
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @return list<Task>
     */
    private static function readMadeByDuring(
        JournalBuilder $query,
        ActorReference $creator,
        CarbonImmutable $from,
        CarbonImmutable $until,
        int $limit,
    ): array {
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
    protected static function scopeForIds(array $ids): self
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
    protected static function scopeNumberOf(string $id): self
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
    protected static function scopeFinishedCountSince(CarbonImmutable $since): self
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
    protected static function scopeProjectIdsOf(array $ids): self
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

    /**
     * The tasks that match the search and states, by id.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeListed(string|null $search, array $states): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * The tasks the subquery selects that match the search and states, by id.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeListedAmong(QueryBuilder $ids, string|null $search, array $states): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongSelectedIds($ids)
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * The tasks the subquery does not select that match the search and states, by id.
     *
     * @param  list<TaskStatus>  $states
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeListedOutside(QueryBuilder $ids, string|null $search, array $states): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->outsideSelectedIds($ids)
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * These held tasks that match the search and states, by id.
     *
     * @param  list<string>  $ids
     * @param  list<TaskStatus>  $states
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeListedHeld(array $ids, string|null $search, array $states): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->amongIds($ids)
            ->matching($search)
            ->inStates($states)
            ->orderBy('id'));
    }

    /**
     * The task read under a key share lock, so it cannot be deleted while it is assigned.
     *
     * @return ScopedRecords<Task, TaskResolver<Task> & RecordResolver<Task>, TaskResolver<Option<Task>> & OptionResolver<Task>, TaskResolver<Collection<int, Task>> & CollectionResolver<Task>, TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>>
     */
    protected static function scopeKeyShared(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->lock('for key share'));
    }

    /**
     * The status of each of these tasks, by id, oldest first; an id with no task is left out.
     *
     * @param  list<string>  $ids
     * @return TaskResolver<array<string, TaskStatus>>
     */
    protected static function scopeStatusesById(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readStatusesById($query, $ids));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @param  list<string>  $ids
     * @return array<string, TaskStatus>
     */
    private static function readStatusesById(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->oldestFirst()->pluck('status', 'id')->all();
    }

    /**
     * Which of these ids name a task.
     *
     * @param  list<string>  $ids
     * @return TaskResolver<list<string>>
     */
    protected static function scopeExistingIdsAmong(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readExistingIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<Task>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readExistingIdsAmong(JournalBuilder $query, array $ids): array
    {
        return array_values(array_map(strval(...), $query->whereKey($ids)->pluck('id')->all()));
    }
}
