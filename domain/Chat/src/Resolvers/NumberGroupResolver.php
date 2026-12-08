<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Records\Models\NumberGroup;
use App\Support\Resolver\ModelResolver;
use Domain\Chat\Resolvers\Concerns\NumberGroupResolverIdeSupport;
use Domain\Chat\Resolvers\Scopes\NumberGroupResolverScopes;

/**
 * The NumberGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NumberGroup>
 */
class NumberGroupResolver extends ModelResolver
{
    use NumberGroupResolverIdeSupport;
    use NumberGroupResolverScopes;
}
