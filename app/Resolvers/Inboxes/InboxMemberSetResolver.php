<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\InboxMemberSet;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Inboxes\Generated\InboxMemberSetResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The InboxMemberSet records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in InboxMemberSetResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<InboxMemberSet>
 *
 * @method static InboxMemberSetResolver<InboxMemberSet> & RecordResolver<InboxMemberSet> oneById(string $id)
 * @method static InboxMemberSetResolver<Option<InboxMemberSet>> & OptionResolver<InboxMemberSet> optionalById(string $id)
 * @method static InboxMemberSetResolver<Collection<int, InboxMemberSet>> & CollectionResolver<InboxMemberSet> manyById(string ...$ids)
 * @method static InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> & PaginatorResolver<InboxMemberSet> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<InboxMemberSet, InboxMemberSetResolver<InboxMemberSet> & RecordResolver<InboxMemberSet>, InboxMemberSetResolver<Option<InboxMemberSet>> & OptionResolver<InboxMemberSet>, InboxMemberSetResolver<Collection<int, InboxMemberSet>> & CollectionResolver<InboxMemberSet>, InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> & PaginatorResolver<InboxMemberSet>> forInbox(string $inboxId)
 * @method static ScopedRecords<InboxMemberSet, InboxMemberSetResolver<InboxMemberSet> & RecordResolver<InboxMemberSet>, InboxMemberSetResolver<Option<InboxMemberSet>> & OptionResolver<InboxMemberSet>, InboxMemberSetResolver<Collection<int, InboxMemberSet>> & CollectionResolver<InboxMemberSet>, InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> & PaginatorResolver<InboxMemberSet>> all(string $memberKey)
 * @method static InboxMemberSetResolver<bool> isHeld(string $memberKey)
 */
class InboxMemberSetResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use InboxMemberSetResolverMakers<T>
     */
    use InboxMemberSetResolverMakers;

    /**
     * The address the inbox holds; none when it holds none.
     *
     * @return ScopedRecords<InboxMemberSet, InboxMemberSetResolver<InboxMemberSet> & RecordResolver<InboxMemberSet>, InboxMemberSetResolver<Option<InboxMemberSet>> & OptionResolver<InboxMemberSet>, InboxMemberSetResolver<Collection<int, InboxMemberSet>> & CollectionResolver<InboxMemberSet>, InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> & PaginatorResolver<InboxMemberSet>>
     */
    protected static function scopeForInbox(string $inboxId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofInbox($inboxId));
    }

    /**
     * The address of the member set with this key, locked for update until the transaction ends; none when no inbox holds it.
     *
     * @return ScopedRecords<InboxMemberSet, InboxMemberSetResolver<InboxMemberSet> & RecordResolver<InboxMemberSet>, InboxMemberSetResolver<Option<InboxMemberSet>> & OptionResolver<InboxMemberSet>, InboxMemberSetResolver<Collection<int, InboxMemberSet>> & CollectionResolver<InboxMemberSet>, InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> & PaginatorResolver<InboxMemberSet>>
     */
    protected static function scopeAll(string $memberKey): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($memberKey));
    }

    /**
     * Whether some inbox holds the address of the member set with this key.
     *
     * @return InboxMemberSetResolver<bool>
     */
    protected static function scopeIsHeld(string $memberKey): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsHeld($query, $memberKey));
    }

    /**
     * @param  JournalBuilder<InboxMemberSet>  $query
     */
    private static function readIsHeld(JournalBuilder $query, string $memberKey): bool
    {
        return $query->whereKey($memberKey)->exists();
    }
}
