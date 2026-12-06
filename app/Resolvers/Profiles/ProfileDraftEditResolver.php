<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\ProfileDraftEditResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<ProfileDraftEdit>
 *
 * @method static ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit> oneById(string $id)
 * @method static ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit> optionalById(string $id)
 * @method static ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit> manyById(string ...$ids)
 * @method static ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProfileDraftEdit, ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>> after(ProfileDraft $draft, int $version, int $limit)
 */
class ProfileDraftEditResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProfileDraftEditResolverMakers<T>
     */
    use ProfileDraftEditResolverMakers;

    /**
     * The ProfileDraftEdit records named after.
     *
     * @return ScopedRecordSelection<ProfileDraftEdit, ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>, ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>>
     */
    protected static function scopeAfter(ProfileDraft $draft, int $version, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->afterVersion($draft, $version)->limit($limit));
    }
}
