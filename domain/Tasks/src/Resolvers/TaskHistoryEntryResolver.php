<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Resolvers\Contracts\TargetResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements TargetResolver<TaskHistoryEntry>
 *
 * @method TaskHistoryEntryResolver oneById(string $id)
 * @method TaskHistoryEntryResolver optionalById(string $id)
 * @method TaskHistoryEntryResolver manyById(string ...$ids)
 * @method TaskHistoryEntryResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection pageFor(string $taskId, int|null $beforeSequence, int $limit)
 */
class TaskHistoryEntryResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use TaskHistoryEntryResolverMakers<T>
     */
    use TaskHistoryEntryResolverMakers;

    /**
     * At most limit of the task's entries before the sequence, newest first, ordered by (sequence, id).
     *
     * @return ScopedRecordSelection<TaskHistoryEntry, TaskHistoryEntryResolver<TaskHistoryEntry> & RecordResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<Option<TaskHistoryEntry>> & OptionResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>> & CollectionResolver<TaskHistoryEntry>, TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>> & PaginatorResolver<TaskHistoryEntry>>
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
