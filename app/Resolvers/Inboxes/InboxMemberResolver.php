<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Actors\ActorReference;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Inboxes\Generated\InboxMemberResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The InboxMember records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in InboxMemberResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<InboxMember>
 *
 * @method static ScopedRecords<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>> activeOf(string $inboxId, ActorReference $actor)
 * @method static ScopedRecords<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>> active(string $inboxId, ActorReference $actor)
 */
class InboxMemberResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use InboxMemberResolverMakers<T>
     */
    use InboxMemberResolverMakers;

    /**
     * The actor's active membership of the inbox.
     *
     * @return ScopedRecords<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>>
     */
    protected static function scopeActiveOf(string $inboxId, ActorReference $actor): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->active()->ofInbox($inboxId)->ofActor($actor));
    }

    /**
     * The actor's active membership of the inbox; none when it is not attached.
     *
     * @return ScopedRecords<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>>
     */
    protected static function scopeActive(string $inboxId, ActorReference $actor): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->active()->ofActor($actor)->ofInbox($inboxId));
    }
}
