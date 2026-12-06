<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\Generated\AgentSessionResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Resolver\ModelResolver;

/**
 * The AgentSession records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<AgentSession>
 */
abstract class AgentSessionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentSessionResolverMakers<T>
     */
    use AgentSessionResolverMakers;
}
