<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Tasks\Models\TaskHistoryEntry;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskHistoryEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TaskHistoryEntry>
 *
 * @method TaskHistoryEntryResolver one(string $id)
 * @method TaskHistoryEntryResolver option(string $id)
 * @method TaskHistoryEntryResolver collection(string ...$ids)
 * @method TaskHistoryEntryResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection pageFor(string $taskId, int|null $beforeSequence, int $limit)
 */
class TaskHistoryEntryResolver extends ModelResolver
{
    /**
     * @return class-string<TaskHistoryEntry>
     */
    public static function modelClass(): string
    {
        return TaskHistoryEntry::class;
    }

    /**
     * At most limit of the task's entries before the sequence, newest first, ordered by (sequence, id).
     *
     * @return ScopedRecordSelection<TaskHistoryEntry>
     */
    protected static function scopePageFor(string $taskId, int|null $beforeSequence, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofTask($taskId)
            ->before($beforeSequence)
            ->newestSequenceFirst()
            ->newestFirst()
            ->limit($limit));
    }
}
