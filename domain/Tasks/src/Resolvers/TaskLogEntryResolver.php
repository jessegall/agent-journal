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
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Resolvers\Generated\TaskLogEntryResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskLogEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskLogEntryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<TaskLogEntry>
 *
 * @method static TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry> oneById(string $id)
 * @method static TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry> optionalById(string $id)
 * @method static TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry> manyById(string ...$ids)
 * @method static TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<TaskLogEntry, TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>, TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>, TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>, TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>> pageAfter(string $taskId, int $sequence, int $limit)
 * @method static ScopedRecordSelection<TaskLogEntry, TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>, TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>, TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>, TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>> pageBefore(string $taskId, int|null $sequence, int $limit)
 * @method static TaskLogEntryResolver<int> nextSequenceFor(Task $task)
 * @method static ScopedRecordSelection<TaskLogEntry, TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>, TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>, TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>, TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>> forTaskWithId(string $taskId, string $entryId)
 */
class TaskLogEntryResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use TaskLogEntryResolverMakers<T>
     */
    use TaskLogEntryResolverMakers;

    /**
     * At most limit of the task's lines after the sequence, oldest first, or before it, newest first.
     *
     * @return ScopedRecordSelection<TaskLogEntry, TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>, TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>, TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>, TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>>
     */
    protected static function scopePageAfter(string $taskId, int $sequence, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofTask($taskId)
            ->after($sequence)
            ->inSequenceOrder()
            ->oldestFirst()
            ->limit($limit));
    }

    /**
     * The TaskLogEntry records named pageBefore.
     *
     * @return ScopedRecordSelection<TaskLogEntry, TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>, TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>, TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>, TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>>
     */
    protected static function scopePageBefore(string $taskId, int|null $sequence, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofTask($taskId)
            ->before($sequence)
            ->newestSequenceFirst()
            ->newestFirst()
            ->limit($limit));
    }

    /**
     * The place the task's next log line takes.
     *
     * @return TaskLogEntryResolver<int>
     */
    protected static function scopeNextSequenceFor(Task $task): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextSequenceFor($query, $task));
    }

    /**
     * @param  JournalBuilder<TaskLogEntry>  $query
     */
    private static function readNextSequenceFor(JournalBuilder $query, Task $task): int
    {
        return (int) $query->ofTask($task->id)->max('sequence') + 1;
    }

    /**
     * The task's log entry with this id.
     *
     * @return ScopedRecordSelection<TaskLogEntry, TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>, TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>, TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>, TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>>
     */
    protected static function scopeForTaskWithId(string $taskId, string $entryId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofTask($taskId)->whereKey($entryId));
    }
}
