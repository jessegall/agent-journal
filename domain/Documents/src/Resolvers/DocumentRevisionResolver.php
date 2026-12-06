<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\Generated\DocumentRevisionResolverMakers;

/**
 * The DocumentRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DocumentRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<DocumentRevision>
 */
class DocumentRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DocumentRevisionResolverMakers<T>
     */
    use DocumentRevisionResolverMakers;
}
