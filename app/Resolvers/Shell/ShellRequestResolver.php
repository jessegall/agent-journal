<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Shell\Concerns\ShellRequestResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ShellRequestResolverScopes;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\ModelResolver;

/**
 * The ShellRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellRequest>
 */
class ShellRequestResolver extends ModelResolver
{
    use ShellRequestResolverIdeSupport;
    use ShellRequestResolverScopes;
}
