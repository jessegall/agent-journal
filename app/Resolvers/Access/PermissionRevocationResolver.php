<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\PermissionRevocation;
use App\Resolvers\Access\Concerns\PermissionRevocationResolverIdeSupport;
use App\Resolvers\Access\Scopes\PermissionRevocationResolverScopes;
use App\Support\Resolver\ModelResolver;

/**
 * The PermissionRevocation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PermissionRevocation>
 */
class PermissionRevocationResolver extends ModelResolver
{
    use PermissionRevocationResolverIdeSupport;
    use PermissionRevocationResolverScopes;
}
