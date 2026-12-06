<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\Generated\ReportResolverMakers;

/**
 * The Report records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ReportResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Report>
 */
class ReportResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ReportResolverMakers<T>
     */
    use ReportResolverMakers;
}
