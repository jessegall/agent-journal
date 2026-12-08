<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\PendingAgentMessage;
use App\Resolvers\Agents\Concerns\PendingAgentMessageResolverIdeSupport;
use App\Resolvers\Agents\Scopes\PendingAgentMessageResolverScopes;
use App\Support\Resolver\ModelResolver;

/**
 * The PendingAgentMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingAgentMessage>
 */
class PendingAgentMessageResolver extends ModelResolver
{
    use PendingAgentMessageResolverIdeSupport;
    use PendingAgentMessageResolverScopes;
}
