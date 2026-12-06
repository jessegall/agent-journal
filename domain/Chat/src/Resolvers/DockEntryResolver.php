<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Inboxes\Models\Inbox;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\Generated\DockEntryResolverMakers;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DockEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DockEntryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<DockEntry>
 *
 * @method static ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> docked(Inbox $inbox, DockIdentity $source)
 * @method static ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> matching(Inbox $inbox, string $entryId, DockIdentity $source)
 */
class DockEntryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DockEntryResolverMakers<T>
     */
    use DockEntryResolverMakers;

    /**
     * The entry of the source in the chat, when it is docked there.
     *
     * @return ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeDocked(Inbox $inbox, DockIdentity $source): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inbox)->ofSource($source));
    }

    /**
     * The entry of this id in the chat, when it still docks this source there.
     *
     * @return ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeMatching(Inbox $inbox, string $entryId, DockIdentity $source): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inInbox($inbox)
            ->ofSource($source)
            ->whereKey($entryId));
    }
}
