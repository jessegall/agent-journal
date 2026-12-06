<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileRevision;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileRevisionResolverMakers;
use App\Support\Resolver\ModelResolver;

/**
 * The ProfileRevision records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileRevision>
 */
abstract class ProfileRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileRevisionResolverMakers<T>
     */
    use ProfileRevisionResolverMakers;
}
