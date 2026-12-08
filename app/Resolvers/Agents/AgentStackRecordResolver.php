<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentStackRecord;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Concerns\AgentStackRecordResolverIdeSupport;
use App\Resolvers\Agents\Scopes\AgentStackRecordResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use PhpOption\Option;

/**
 * The AgentStackRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentStackRecord>
 */
class AgentStackRecordResolver extends ModelResolver
{
    use AgentStackRecordResolverIdeSupport;
    use AgentStackRecordResolverScopes;

    /** @return Option<AgentStackRecord> */
    /**
     * The open stacks that tick, from this stack on, oldest first, at most this many.
     *
     * @return ScopedRecordSelection<AgentStackRecord>
     */
    public static function tickingOpenFrom(string $stackId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->tickingOpen()
            ->fromKey($stackId)
            ->oldestFirst()
            ->limit($limit));
    }
}
