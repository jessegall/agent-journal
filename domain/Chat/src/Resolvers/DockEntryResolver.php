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
 * @method static ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> ofSource(DockIdentity $source)
 * @method static ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> inInboxByAssignedAt(Inbox $inbox, int $limit)
 * @method static ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> inInboxOlderThan(Inbox $inbox, string|null $assignedAt, string|null $entryId, int $limit)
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

    /**
     * Whether any chat docks the source.
     *
     * @return DockEntryResolver<bool>
     */
    public static function isSourceDocked(DockIdentity $source): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsSourceDocked($query, $source));
    }

    /**
     * @param  JournalBuilder<DockEntry>  $query
     */
    private static function readIsSourceDocked(JournalBuilder $query, DockIdentity $source): bool
    {
        return $query->ofSource($source)->exists();
    }

    /**
     * The ids of the inboxes that dock the source, at most the limit.
     *
     * @return DockEntryResolver<list<string>>
     */
    public static function inboxIdsDocking(DockIdentity $source, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readInboxIdsDocking($query, $source, $limit));
    }

    /**
     * @param  JournalBuilder<DockEntry>  $query
     * @return list<string>
     */
    private static function readInboxIdsDocking(JournalBuilder $query, DockIdentity $source, int $limit): array
    {
        $inboxIds = $query->ofSource($source)->limit($limit)->pluck('inbox_id')->all();

        return self::idsOf($inboxIds);
    }

    /**
     * The source's dock entries in every chat.
     *
     * @return ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeOfSource(DockIdentity $source): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSource($source));
    }

    /**
     * The inbox's dock entries in the order they were assigned, at most this many.
     *
     * @return ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeInInboxByAssignedAt(Inbox $inbox, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inInbox($inbox)
            ->byAssignedAt()
            ->limit($limit));
    }

    /**
     * The inbox's dock entries older than this place, newest first, at most this many.
     *
     * @return ScopedRecords<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeInInboxOlderThan(
        Inbox $inbox,
        string|null $assignedAt,
        string|null $entryId,
        int $limit,
    ): ScopedRecords {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inInbox($inbox)
            ->olderThan($assignedAt, $entryId)
            ->newestAssignedFirst()
            ->limit($limit));
    }
}
