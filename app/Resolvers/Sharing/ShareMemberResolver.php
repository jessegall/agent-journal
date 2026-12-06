<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sharing\Generated\ShareMemberResolverMakers;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareMember;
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
 * The ShareMember records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareMemberResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ShareMember>
 *
 * @method static ScopedRecords<ShareMember, ShareMemberResolver<ShareMember> & RecordResolver<ShareMember>, ShareMemberResolver<Option<ShareMember>> & OptionResolver<ShareMember>, ShareMemberResolver<Collection<int, ShareMember>> & CollectionResolver<ShareMember>, ShareMemberResolver<LengthAwarePaginator<int, ShareMember>> & PaginatorResolver<ShareMember>> currentOf(Share $share)
 */
class ShareMemberResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShareMemberResolverMakers<T>
     */
    use ShareMemberResolverMakers;

    /**
     * The members the share's current scope still approves.
     *
     * @return ScopedRecords<ShareMember, ShareMemberResolver<ShareMember> & RecordResolver<ShareMember>, ShareMemberResolver<Option<ShareMember>> & OptionResolver<ShareMember>, ShareMemberResolver<Collection<int, ShareMember>> & CollectionResolver<ShareMember>, ShareMemberResolver<LengthAwarePaginator<int, ShareMember>> & PaginatorResolver<ShareMember>>
     */
    protected static function scopeCurrentOf(Share $share): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofScope($share)->stillApproved()->oldestFirst());
    }
}
