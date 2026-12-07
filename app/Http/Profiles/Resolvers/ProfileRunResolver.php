<?php

declare(strict_types=1);

namespace App\Http\Profiles\Resolvers;

use App\Profiles\Models\ProfileRun;
use App\Support\Resolver\ModelResolver;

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
    /**
     * @return class-string<ProfileRun>
     */
    public static function modelClass(): string
    {
        return ProfileRun::class;
    }
}
