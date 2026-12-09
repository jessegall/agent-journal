<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\Concerns\ProblemChangeResolverIdeSupport;
use Domain\Problems\Resolvers\Scopes\ProblemChangeResolverScopes;

/**
 * The ProblemChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProblemChange>
 */
class ProblemChangeResolver extends ModelResolver
{
    use ProblemChangeResolverIdeSupport;
    use ProblemChangeResolverScopes;
}
