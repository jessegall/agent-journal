<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraftEdit;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ProfileDraftEditResolverMakers;
use App\Support\Resolver\ModelResolver;

/**
 * The ProfileDraftEdit records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileDraftEdit>
 */
abstract class ProfileDraftEditResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileDraftEditResolverMakers<T>
     */
    use ProfileDraftEditResolverMakers;
}
