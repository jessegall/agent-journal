<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Sharing\Concerns\ShareInstallationResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\ShareInstallationResolverScopes;
use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\ModelResolver;

/**
 * The ShareInstallation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareInstallation>
 */
class ShareInstallationResolver extends ModelResolver
{
    use ShareInstallationResolverIdeSupport;
    use ShareInstallationResolverScopes;
}
