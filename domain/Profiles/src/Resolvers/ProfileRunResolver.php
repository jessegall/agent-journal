<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\ProfileRun;
use Domain\Profiles\Resolvers\Concerns\ProfileRunResolverIdeSupport;
use Domain\Profiles\Resolvers\Scopes\ProfileRunResolverScopes;

/**
 * The ProfileRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileRun>
 */
class ProfileRunResolver extends ModelResolver
{
    use ProfileRunResolverIdeSupport;
    use ProfileRunResolverScopes;
}
