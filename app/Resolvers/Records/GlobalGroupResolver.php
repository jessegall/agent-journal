<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\GlobalGroup;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Records\Generated\GlobalGroupResolverMakers;
use App\Support\Resolver\ModelResolver;

/**
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in GlobalGroupResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<GlobalGroup>
 */
class GlobalGroupResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use GlobalGroupResolverMakers<T>
     */
    use GlobalGroupResolverMakers;
}
