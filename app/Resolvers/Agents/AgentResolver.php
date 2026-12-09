<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\Concerns\AgentResolverIdeSupport;
use App\Resolvers\Agents\Scopes\AgentResolverScopes;
use App\Support\Resolver\ModelResolver;

/**
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Agent>
 */
class AgentResolver extends ModelResolver
{
    use AgentResolverIdeSupport;
    use AgentResolverScopes;
}
