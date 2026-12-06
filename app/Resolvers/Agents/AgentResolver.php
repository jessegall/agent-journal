<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\Generated\AgentResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Resolver\ModelResolver;

/**
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Agent>
 */
abstract class AgentResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentResolverMakers<T>
     */
    use AgentResolverMakers;
}
