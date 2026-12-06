<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileRevisionRetirementResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The ProfileRevisionRetirement records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProfileRevisionRetirementResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileRevisionRetirement>
 */
class ProfileRevisionRetirementResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function isRetired(ProfileKey $key, int $revision): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsRetired($query, $key, $revision));
    }

    /**
     * @param  JournalBuilder<ProfileRevisionRetirement>  $query
     */
    private static function readIsRetired(JournalBuilder $query, ProfileKey $key, int $revision): bool
    {
        return $query->ofRevision($key, $revision)->exists();
    }
}
