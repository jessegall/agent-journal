<?php

declare(strict_types=1);

namespace App\Resolvers\Setups;

use App\Resolvers\Setups\Concerns\SetupRunResolverIdeSupport;
use App\Resolvers\Setups\Scopes\SetupRunResolverScopes;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\ModelResolver;

/**
 * The SetupRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SetupRun>
 */
class SetupRunResolver extends ModelResolver
{
    use SetupRunResolverIdeSupport;
    use SetupRunResolverScopes;
}
