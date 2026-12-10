<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\Concerns\GithubHandoverResolverIdeSupport;
use Domain\Integrations\Resolvers\Scopes\GithubHandoverResolverScopes;
use Exception;

/**
 * The GithubHandover records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GithubHandover>
 */
class GithubHandoverResolver extends ModelResolver
{
    use GithubHandoverResolverIdeSupport;
    use GithubHandoverResolverScopes;

    /**
     * A handover is read in scope only by the code it waits on, so finding none means the code is unknown.
     */
    protected static function missingInScope(): Exception
    {
        return GithubHandoverRefused::codeUnknown();
    }
}
