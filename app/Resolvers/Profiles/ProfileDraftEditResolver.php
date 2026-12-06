<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileDraftEditResolverMakers;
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
 * The ProfileDraftEdit records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileDraftEdit>
 *
 * @method static ScopedRecords<ProfileDraftEdit, ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>> after(ProfileDraft $draft, int $version, int $limit)
 */
class ProfileDraftEditResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileDraftEditResolverMakers<T>
     */
    use ProfileDraftEditResolverMakers;

    /**
     * The ProfileDraftEdit records named after.
     *
     * @return ScopedRecords<ProfileDraftEdit, ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>>
     */
    protected static function scopeAfter(ProfileDraft $draft, int $version, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->afterVersion($draft, $version)->limit($limit));
    }
}
