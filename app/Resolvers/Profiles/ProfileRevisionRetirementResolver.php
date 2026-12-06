<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Profiles\Generated\ProfileRevisionRetirementResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The ProfileRevisionRetirement records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProfileRevisionRetirementResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ProfileRevisionRetirement>
 *
 * @method ProfileRevisionRetirementResolver oneById(string $id)
 * @method ProfileRevisionRetirementResolver optionalById(string $id)
 * @method ProfileRevisionRetirementResolver manyById(string ...$ids)
 * @method ProfileRevisionRetirementResolver pageById(RecordPage $page, string ...$ids)
 * @method ProfileRevisionRetirementResolver isRetired(ProfileKey $key, int $revision)
 */
class ProfileRevisionRetirementResolver extends ModelResolver implements TargetResolver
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
