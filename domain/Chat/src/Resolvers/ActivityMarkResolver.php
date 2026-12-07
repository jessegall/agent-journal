<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Chat\Models\ActivityMark;

/**
 * The ActivityMark records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ActivityMark>
 */
class ActivityMarkResolver extends ModelResolver
{
    /**
     * @return class-string<ActivityMark>
     */
    public static function modelClass(): string
    {
        return ActivityMark::class;
    }
}
