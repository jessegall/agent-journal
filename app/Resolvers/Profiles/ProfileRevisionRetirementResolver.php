<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\ProfileKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The ProfileRevisionRetirement records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileRevisionRetirement>
 *
 * @method ProfileRevisionRetirementResolver one(string $id)
 * @method ProfileRevisionRetirementResolver option(string $id)
 * @method ProfileRevisionRetirementResolver collection(string ...$ids)
 * @method ProfileRevisionRetirementResolver paginator(RecordPage $page, string ...$ids)
 * @method ProfileRevisionRetirementResolver isRetired(ProfileKey $key, int $revision)
 */
class ProfileRevisionRetirementResolver extends ModelResolver
{
    /**
     * @return class-string<ProfileRevisionRetirement>
     */
    public static function modelClass(): string
    {
        return ProfileRevisionRetirement::class;
    }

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
