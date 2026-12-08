<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\Concerns\IntegrationAccountResolverIdeSupport;
use Domain\Integrations\Resolvers\Scopes\IntegrationAccountResolverScopes;

/**
 * The IntegrationAccount records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, IntegrationAccount>
 */
class IntegrationAccountResolver extends ModelResolver
{
    use IntegrationAccountResolverIdeSupport;
    use IntegrationAccountResolverScopes;
}
