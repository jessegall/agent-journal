<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\InboxMemberSet;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The InboxMemberSet records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, InboxMemberSet>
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
    public static function forInbox(string $inboxId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forInbox($inboxId));
    }

    /**
     * Whether some inbox holds the address of the member set with this key.
     *
     * @return InboxMemberSetResolver<bool>
     */
    public static function isHeld(string $memberKey): self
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
