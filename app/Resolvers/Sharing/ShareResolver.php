<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sharing\Generated\ShareResolverMakers;
use App\Sharing\Exceptions\ShareProposalUnavailable;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareListFilters;
use App\Support\Data\RecordIdentity;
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
 * The Share records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Share>
 *
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> pastDeadline(int $most)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> proposal(string $id)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> liveFor(RecordIdentity $root)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> listPage(ShareListFilters $filters, int $records)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> byId(string $id)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> grantedBy(string $ownerUserId, string $id)
 */
class ShareResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShareResolverMakers<T>
     */
    use ShareResolverMakers;

    /**
     * The proposals and live shares whose deadline has passed but whose state has not caught up, oldest first and locked, at most the given number.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopePastDeadline(int $most): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->pastDeadline()->oldestFirst()->limit($most));
    }

    /**
     * The unexpired proposal of this id, locked until the transaction ends.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeProposal(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($id)
            ->proposedNow())
            ->refusing(ShareProposalUnavailable::for($id));
    }

    /**
     * The newest live, unexpired share of the root, if it has one.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeLiveFor(RecordIdentity $root): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRoot($root)->liveNow()->newestFirst());
    }

    /**
     * One page of shares and proposals, newest first, narrowed by the owner's filters; one more row than the page holds is read so the caller knows whether another page follows.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeListPage(ShareListFilters $filters, int $records): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->newestFirst()->filteredBy($filters)->limit($records + 1));
    }

    /**
     * The share of this id, if there is one.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeById(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The share of this id granted by the owner, if there is one.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeGrantedBy(string $ownerUserId, string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->grantedByOwner($ownerUserId));
    }
}
