<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\EvidenceReadResolverMakers;
use App\Shell\Models\EvidenceRead;
use App\Support\Resolver\ModelResolver;

/**
 * The EvidenceRead records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in EvidenceReadResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<EvidenceRead>
 */
class EvidenceReadResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use EvidenceReadResolverMakers<T>
     */
    use EvidenceReadResolverMakers;
}
