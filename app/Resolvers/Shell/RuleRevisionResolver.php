<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\RuleRevisionResolverMakers;
use App\Shell\Models\RuleRevision;
use App\Support\Resolver\ModelResolver;

/**
 * The RuleRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RuleRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<RuleRevision>
 */
class RuleRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RuleRevisionResolverMakers<T>
     */
    use RuleRevisionResolverMakers;
}
