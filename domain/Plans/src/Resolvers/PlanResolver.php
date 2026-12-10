<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\Concerns\PlanResolverIdeSupport;
use Domain\Plans\Resolvers\Scopes\PlanResolverScopes;

/**
 * The Plan records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Plan>
 */
class PlanResolver extends ModelResolver
{
    use PlanResolverIdeSupport;
    use PlanResolverScopes;

    protected static function missing(string $id): PlanMissing
    {
        return PlanMissing::withId($id);
    }
}
