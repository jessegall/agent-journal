<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Domain\Tasks\Exceptions\TaskRunMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\Generated\TaskRunResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The TaskRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<TaskRun>
 *
 * @method static TaskRunResolver<TaskRun> & RecordResolver<TaskRun> oneById(string $id)
 * @method static TaskRunResolver<Option<TaskRun>> & OptionResolver<TaskRun> optionalById(string $id)
 * @method static TaskRunResolver<Collection<int, TaskRun>> & CollectionResolver<TaskRun> manyById(string ...$ids)
 * @method static TaskRunResolver<LengthAwarePaginator<int, TaskRun>> & PaginatorResolver<TaskRun> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<TaskRun, TaskRunResolver<TaskRun> & RecordResolver<TaskRun>, TaskRunResolver<Option<TaskRun>> & OptionResolver<TaskRun>, TaskRunResolver<Collection<int, TaskRun>> & CollectionResolver<TaskRun>, TaskRunResolver<LengthAwarePaginator<int, TaskRun>> & PaginatorResolver<TaskRun>> numberedOf(Task $task, int $number)
 * @method static ScopedRecords<TaskRun, TaskRunResolver<TaskRun> & RecordResolver<TaskRun>, TaskRunResolver<Option<TaskRun>> & OptionResolver<TaskRun>, TaskRunResolver<Collection<int, TaskRun>> & CollectionResolver<TaskRun>, TaskRunResolver<LengthAwarePaginator<int, TaskRun>> & PaginatorResolver<TaskRun>> forTask(Task $task, int $number)
 * @method static TaskRunResolver<\Illuminate\Database\Eloquent\Collection<int, TaskRun>> forPairs(list<array{0: string, 1: int}> $pairs)
 * @method static TaskRunResolver<Option<TaskRun>> currentOf(Task $task)
 */
class TaskRunResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use TaskRunResolverMakers<T>
     */
    use TaskRunResolverMakers;

    /**
     * The task's run of that number, which must exist.
     *
     * @return ScopedRecords<TaskRun, TaskRunResolver<TaskRun> & RecordResolver<TaskRun>, TaskRunResolver<Option<TaskRun>> & OptionResolver<TaskRun>, TaskRunResolver<Collection<int, TaskRun>> & CollectionResolver<TaskRun>, TaskRunResolver<LengthAwarePaginator<int, TaskRun>> & PaginatorResolver<TaskRun>>
     */
    protected static function scopeNumberedOf(Task $task, int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($task->id, $number))
            ->refusing(TaskRunMissing::forRun($task->number, $number));
    }

    /**
     * The task's run of this number, when it was started.
     *
     * @return ScopedRecords<TaskRun, TaskRunResolver<TaskRun> & RecordResolver<TaskRun>, TaskRunResolver<Option<TaskRun>> & OptionResolver<TaskRun>, TaskRunResolver<Collection<int, TaskRun>> & CollectionResolver<TaskRun>, TaskRunResolver<LengthAwarePaginator<int, TaskRun>> & PaginatorResolver<TaskRun>>
     */
    protected static function scopeForTask(Task $task, int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($task->id, $number));
    }

    /**
     * The started runs among exact task and run number pairs, in one bounded query; a pair never started is left out.
     *
     * @param  list<array{0: string, 1: int}>  $pairs
     * @return TaskRunResolver<\Illuminate\Database\Eloquent\Collection<int, TaskRun>>
     */
    protected static function scopeForPairs(array $pairs): self
    {
        return new self(static fn (JournalBuilder $query) => self::readForPairs($query, $pairs));
    }

    /**
     * @param  JournalBuilder<TaskRun>  $query
     * @param  list<array{0: string, 1: int}>  $pairs
     * @return \Illuminate\Database\Eloquent\Collection<int, TaskRun>
     */
    private static function readForPairs(JournalBuilder $query, array $pairs): \Illuminate\Database\Eloquent\Collection
    {
        if ($pairs === []) {
            return new \Illuminate\Database\Eloquent\Collection();
        }

        return $query
            ->ofAnyPair($pairs)
            ->limit(count($pairs))
            ->get();
    }

    /**
     * The task's latest run, when it was ever started.
     *
     * @return TaskRunResolver<Option<TaskRun>>
     */
    protected static function scopeCurrentOf(Task $task): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCurrentOf($query, $task));
    }

    /**
     * @param  JournalBuilder<TaskRun>  $query
     * @return Option<TaskRun>
     */
    private static function readCurrentOf(JournalBuilder $query, Task $task): Option
    {
        return self::latestRunOf($query, $task);
    }

    /**
     * @param  JournalBuilder<TaskRun>  $query
     * @return Option<TaskRun>
     */
    private static function latestRunOf(JournalBuilder $query, Task $task): Option
    {
        if ($task->run_number === 0) {
            return None::create();
        }

        return Option::fromValue($query->ofRun($task->id, $task->run_number)->first());
    }
}
