<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\InboxMemberSet;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The InboxMemberSet records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, InboxMemberSet>
 *
 * @method InboxMemberSetResolver<InboxMemberSet> one(string $id)
 * @method InboxMemberSetResolver<Option<InboxMemberSet>> option(string $id)
 * @method InboxMemberSetResolver collection(string ...$ids)
 * @method InboxMemberSetResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forInbox(string $inboxId)
 * @method InboxMemberSetResolver<bool> isHeld(string $memberKey)
 *
 * @phpstan-method InboxMemberSetResolver<Collection<int, InboxMemberSet>> collection(string ...$ids)
 * @phpstan-method InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> paginator(RecordPage $page, string ...$ids)
 */
class InboxMemberSetResolver extends ModelResolver
{
    /**
     * @return class-string<InboxMemberSet>
     */
    public static function modelClass(): string
    {
        return InboxMemberSet::class;
    }

    /**
     * The address the inbox holds; none when it holds none.
     *
     * @return ScopedRecordSelection<InboxMemberSet>
     */
    protected static function scopeForInbox(string $inboxId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forInbox($inboxId));
    }

    /**
     * Whether some inbox holds the address of the member set with this key.
     *
     * @return InboxMemberSetResolver<bool>
     */
    protected static function scopeIsHeld(string $memberKey): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsHeld($query, $memberKey));
    }

    /**
     * @param  JournalBuilder<InboxMemberSet>  $query
     */
    private static function readIsHeld(JournalBuilder $query, string $memberKey): bool
    {
        return $query->whereKey($memberKey)->exists();
    }
}
