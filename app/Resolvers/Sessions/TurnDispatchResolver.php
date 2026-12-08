<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Sessions\Concerns\TurnDispatchResolverIdeSupport;
use App\Resolvers\Sessions\Scopes\TurnDispatchResolverScopes;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\ModelResolver;

/**
 * The TurnDispatch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TurnDispatch>
 */
class TurnDispatchResolver extends ModelResolver
{
    use TurnDispatchResolverIdeSupport;
    use TurnDispatchResolverScopes;
}
