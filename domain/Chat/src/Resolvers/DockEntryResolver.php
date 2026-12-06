<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Inboxes\Models\Inbox;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DockEntry records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DockEntry>
 *
 * @method DockEntryResolver one(string $id)
 * @method DockEntryResolver option(string $id)
 * @method DockEntryResolver collection(string ...$ids)
 * @method DockEntryResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection inInboxForSource(Inbox $inbox, DockIdentity $source)
 * @method ScopedRecordSelection inInboxWithIdForSource(Inbox $inbox, string $entryId, DockIdentity $source)
 * @method DockEntryResolver isSourceDocked(DockIdentity $source)
 * @method DockEntryResolver inboxIdsDocking(DockIdentity $source, int $limit)
 * @method ScopedRecordSelection forSource(DockIdentity $source)
 * @method ScopedRecordSelection inInboxByAssignedAt(Inbox $inbox, int $limit)
 * @method ScopedRecordSelection inInboxOlderThan(Inbox $inbox, string|null $assignedAt, string|null $entryId, int $limit)
 */
class DockEntryResolver extends ModelResolver
{
    /**
     * @return class-string<DockEntry>
     */
    public static function modelClass(): string
    {
        return DockEntry::class;
    }

    /**
     * The entry of the source in the chat, when it is docked there.
     *
     * @return ScopedRecordSelection<DockEntry>
     */
    protected static function scopeInInboxForSource(Inbox $inbox, DockIdentity $source): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inbox)->ofSource($source));
    }

    /**
     * The entry of this id in the chat, when it still docks this source there.
     *
     * @return ScopedRecordSelection<DockEntry>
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
     * @return ScopedRecordSelection<DockEntry>
     */
    protected static function scopeForSource(DockIdentity $source): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofSource($source));
    }

    /**
     * The inbox's dock entries in the order they were assigned, at most this many.
     *
     * @return ScopedRecordSelection<DockEntry>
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
     * @return ScopedRecordSelection<DockEntry>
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
