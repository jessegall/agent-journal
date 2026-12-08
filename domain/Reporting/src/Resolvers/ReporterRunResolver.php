<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\Concerns\ReporterRunResolverIdeSupport;
use Domain\Reporting\Resolvers\Scopes\ReporterRunResolverScopes;

/**
 * The ReporterRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReporterRun>
 */
class ReporterRunResolver extends ModelResolver
{
    use ReporterRunResolverIdeSupport;
    use ReporterRunResolverScopes;
}
