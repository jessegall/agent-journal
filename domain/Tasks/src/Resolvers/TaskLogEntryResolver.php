<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskLogEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TaskLogEntry>
 *
 * @method TaskLogEntryResolver one(string $id)
 * @method TaskLogEntryResolver option(string $id)
 * @method TaskLogEntryResolver collection(string ...$ids)
 * @method TaskLogEntryResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection pageAfter(string $taskId, int $sequence, int $limit)
 * @method ScopedRecordSelection pageBefore(string $taskId, int|null $sequence, int $limit)
 * @method TaskLogEntryResolver nextSequenceFor(Task $task)
 * @method ScopedRecordSelection forTaskWithId(string $taskId, string $entryId)
 */
class TaskLogEntryResolver extends ModelResolver
{
    /**
     * @return class-string<TaskLogEntry>
     */
    public static function modelClass(): string
    {
        return TaskLogEntry::class;
    }

    /**
     * At most limit of the task's lines after the sequence, oldest first, or before it, newest first.
     *
     * @return ScopedRecordSelection<TaskLogEntry>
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
     * @return ScopedRecordSelection<TaskLogEntry>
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
     * @return ScopedRecordSelection<TaskLogEntry>
     */
    protected static function scopeForTaskWithId(string $taskId, string $entryId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofTask($taskId)->whereKey($entryId));
    }
}
