<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\ProfileRevisionRetirementResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileRevisionRetirement records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProfileRevisionRetirementResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProfileRevisionRetirement>
 *
 * @method static ProfileRevisionRetirementResolver<ProfileRevisionRetirement> & RecordResolver<ProfileRevisionRetirement> oneById(string $id)
 * @method static ProfileRevisionRetirementResolver<Option<ProfileRevisionRetirement>> & OptionResolver<ProfileRevisionRetirement> optionalById(string $id)
 * @method static ProfileRevisionRetirementResolver<Collection<int, ProfileRevisionRetirement>> & CollectionResolver<ProfileRevisionRetirement> manyById(string ...$ids)
 * @method static ProfileRevisionRetirementResolver<LengthAwarePaginator<int, ProfileRevisionRetirement>> & PaginatorResolver<ProfileRevisionRetirement> pageById(RecordPage $page, string ...$ids)
 * @method static ProfileRevisionRetirementResolver<bool> isRetired(ProfileKey $key, int $revision)
 */
class ProfileRevisionRetirementResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProfileRevisionRetirementResolverMakers<T>
     */
    use ProfileRevisionRetirementResolverMakers;

    /**
     * Whether this revision of the profile was retired.
     *
     * @return ProfileRevisionRetirementResolver<bool>
     */
    protected static function scopeIsRetired(ProfileKey $key, int $revision): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsRetired($query, $key, $revision));
    }

    /**
     * @param  JournalBuilder<ProfileRevisionRetirement>  $query
     */
    private static function readIsRetired(JournalBuilder $query, ProfileKey $key, int $revision): bool
    {
        return $query->ofRevision($key, $revision)->exists();
    }
}
