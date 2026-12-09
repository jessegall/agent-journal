<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\Concerns\ProblemResolverIdeSupport;
use Domain\Problems\Resolvers\Scopes\ProblemResolverScopes;

/**
 * The Problem records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Problem>
 */
class ProblemResolver extends ModelResolver
{
    use ProblemResolverIdeSupport;
    use ProblemResolverScopes;
}
