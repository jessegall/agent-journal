<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\Concerns\ReportResolverIdeSupport;
use Domain\Documents\Resolvers\Scopes\ReportResolverScopes;

/**
 * The Report records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Report>
 */
class ReportResolver extends ModelResolver
{
    use ReportResolverIdeSupport;
    use ReportResolverScopes;

    /**
     * The reports published and shared with the caller.
     */
    public function sharedPublished(): static
    {
        return $this->within(self::scopeSharedPublished());
    }
}
