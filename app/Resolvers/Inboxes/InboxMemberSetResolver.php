<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\InboxMemberSet;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Inboxes\Scopes\InboxMemberSetResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use InboxMemberSetResolverScopes;

    /**
     * @return class-string<InboxMemberSet>
     */
    public static function modelClass(): string
    {
        return InboxMemberSet::class;
    }

    /**
     * The InboxMemberSet of the id; a missing one is refused by name.
     *
     * @return InboxMemberSetResolver<InboxMemberSet>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The InboxMemberSet of the id, or none.
     *
     * @return InboxMemberSetResolver<Option<InboxMemberSet>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every InboxMemberSet of the ids, in key order; a missing one is refused by name.
     *
     * @return InboxMemberSetResolver<Collection<int, InboxMemberSet>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
