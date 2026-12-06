<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Inboxes\Models\Inbox;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<DockEntry>
 *
 * @method static DockEntryResolver<DockEntry> & RecordResolver<DockEntry> oneById(string $id)
 * @method static DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry> optionalById(string $id)
 * @method static DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry> manyById(string ...$ids)
 * @method static DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> inInboxForSource(Inbox $inbox, DockIdentity $source)
 * @method static ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> inInboxWithIdForSource(Inbox $inbox, string $entryId, DockIdentity $source)
 * @method static DockEntryResolver<bool> isSourceDocked(DockIdentity $source)
 * @method static DockEntryResolver<list<string>> inboxIdsDocking(DockIdentity $source, int $limit)
 * @method static ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> forSource(DockIdentity $source)
 * @method static ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> inInboxByAssignedAt(Inbox $inbox, int $limit)
 * @method static ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>> inInboxOlderThan(Inbox $inbox, string|null $assignedAt, string|null $entryId, int $limit)
 */
class DockEntryResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use DockEntryResolverMakers<T>
     */
    use DockEntryResolverMakers;

    /**
     * The entry of the source in the chat, when it is docked there.
     *
     * @return ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeInInboxForSource(Inbox $inbox, DockIdentity $source): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inbox)->ofSource($source));
    }

    /**
     * The entry of this id in the chat, when it still docks this source there.
     *
     * @return ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeInInboxWithIdForSource(Inbox $inbox, string $entryId, DockIdentity $source): ScopedRecordSelection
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
    protected static function scopeIsSourceDocked(DockIdentity $source): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsSourceDocked($query, $source));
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
    protected static function scopeInboxIdsDocking(DockIdentity $source, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readInboxIdsDocking($query, $source, $limit));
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
     * @return ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeForSource(DockIdentity $source): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSource($source));
    }

    /**
     * The inbox's dock entries in the order they were assigned, at most this many.
     *
     * @return ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeInInboxByAssignedAt(Inbox $inbox, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inInbox($inbox)
            ->byAssignedAt()
            ->limit($limit));
    }

    /**
     * The inbox's dock entries older than this place, newest first, at most this many.
     *
     * @return ScopedRecordSelection<DockEntry, DockEntryResolver<DockEntry> & RecordResolver<DockEntry>, DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>, DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>, DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>>
     */
    protected static function scopeInInboxOlderThan(
        Inbox $inbox,
        string|null $assignedAt,
        string|null $entryId,
        int $limit,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inInbox($inbox)
            ->olderThan($assignedAt, $entryId)
            ->newestAssignedFirst()
            ->limit($limit));
    }
}
