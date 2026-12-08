<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Http\Resolvers\Scopes\ProfileRunResolverScopes;
use Domain\Profiles\Models\ProfileRun;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileRun>
 */
class ProfileRunResolver extends ModelResolver
{
    use ProfileRunResolverScopes;

    /**
     * @return class-string<ProfileRun>
     */
    public static function modelClass(): string
    {
        return ProfileRun::class;
    }
}
