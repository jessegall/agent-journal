<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Concerns\AgentResolverIdeSupport;
use App\Resolvers\Agents\Scopes\AgentResolverScopes;
use App\Support\IdList;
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

    /**
     * The names of these agents, by agent id.
     *
     * @param  string|list<string>  ...$ids
     * @return AgentResolver<array<string, string>>
     */
    public static function namesById(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        return self::reading(static fn (JournalBuilder $query) => self::readNamesById($query, $flatIds));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @param  string|list<string>  ...$ids
     * @return array<string, string>
     */
    private static function readNamesById(JournalBuilder $query, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return $query->whereKey($flatIds)->pluck('name', 'id')->all();
    }
}
