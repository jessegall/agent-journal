<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderPosition;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Processes\Generated\ReaderPositionResolverMakers;
use App\Support\Resolver\ModelResolver;

/**
 * The ReaderPosition records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReaderPositionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ReaderPosition>
 */
class ReaderPositionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ReaderPositionResolverMakers<T>
     */
    use ReaderPositionResolverMakers;
}
