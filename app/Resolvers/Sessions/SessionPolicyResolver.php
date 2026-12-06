<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\SessionPolicyResolverMakers;
use App\Sessions\Models\SessionPolicy;
use App\Support\Resolver\ModelResolver;

/**
 * The SessionPolicy records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SessionPolicyResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SessionPolicy>
 */
class SessionPolicyResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SessionPolicyResolverMakers<T>
     */
    use SessionPolicyResolverMakers;
}
