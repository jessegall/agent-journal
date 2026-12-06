<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\Profile;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileResolverMakers;
use App\Support\Resolver\ModelResolver;

/**
 * The Profile records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Profile>
 */
abstract class ProfileResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileResolverMakers<T>
     */
    use ProfileResolverMakers;
}
