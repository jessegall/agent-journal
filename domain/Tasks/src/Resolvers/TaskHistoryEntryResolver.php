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
use Domain\Tasks\Models\TaskHistoryEntry;
use Domain\Tasks\Resolvers\Generated\TaskHistoryEntryResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TaskHistoryEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TaskHistoryEntryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TaskHistoryEntry>
 *
 * @method static ScopedRecords<TaskHistoryEntry, TaskHistoryEntryResolver<TaskHistoryEntry> & RecordResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<Option<TaskHistoryEntry>> & OptionResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>> & CollectionResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>> & PaginatorResolver<TaskHistoryEntry>> pageOf(string $taskId, int|null $beforeSequence, int $limit)
 */
class TaskHistoryEntryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use TaskHistoryEntryResolverMakers<T>
     */
    use TaskHistoryEntryResolverMakers;

    /**
     * At most limit of the task's entries before the sequence, newest first, ordered by (sequence, id).
     *
     * @return ScopedRecords<TaskHistoryEntry, TaskHistoryEntryResolver<TaskHistoryEntry> & RecordResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<Option<TaskHistoryEntry>> & OptionResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>> & CollectionResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>> & PaginatorResolver<TaskHistoryEntry>>
     */
    protected static function scopePageOf(string $taskId, int|null $beforeSequence, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofTask($taskId)
            ->before($beforeSequence)
            ->newestSequenceFirst()
            ->newestFirst()
            ->limit($limit));
    }
}
